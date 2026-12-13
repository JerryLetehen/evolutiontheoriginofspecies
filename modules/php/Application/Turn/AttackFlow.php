<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\AnimalEaten;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\AttackerPoisoned;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\DefenseUsed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FoodShared;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\ScavengerFed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\AttackResolver;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Scavenged;

final class AttackFlow
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly CardZones $cards,
        private readonly EventBus $events,
        private readonly AttackResolver $resolver,
    ) {
    }

    public function proceed(Board $board): ?int
    {
        while ($board->attack !== null) {
            $options = $this->resolver->options($board);
            if ($options === []) {
                $this->eat($board);

                return null;
            }
            if (count($options) !== 1 || !$options[0]->hasOneChoice()) {
                $this->boards->save($board);

                return $this->resolver->defenderId($board);
            }
            $this->defend($board, $options[0]->traitId, $options[0]->choices[0]);
        }

        return null;
    }

    public function defend(Board $board, string $traitId, int $choice): void
    {
        $applied = $this->resolver->defend($board, $traitId, $choice);
        if ($applied->result->droppedCardId !== null) {
            $this->cards->discard([$applied->result->droppedCardId], $applied->ownerId);
        }
        $this->boards->save($board);
        $this->events->publish(new DefenseUsed($applied));
        foreach ($applied->shared as $given) {
            $this->events->publish(new FoodShared($given));
        }
    }

    public function eat(Board $board): void
    {
        $result = $this->resolver->eat($board);
        $this->cards->discard($result->victimCardIds, $result->victimOwnerId);
        $this->boards->save($board);

        $this->events->publish(new AnimalEaten(
            $result->attackerId,
            $result->attackerOwnerId,
            $result->victimId,
            $result->victimOwnerId,
            $result->blueGained,
            $result->fatGained,
            $result->blueLost,
        ));
        foreach ($result->shared as $given) {
            $this->events->publish(new FoodShared($given));
        }
        if ($result->attackerPoisoned) {
            $this->events->publish(new AttackerPoisoned($result->attackerId, $result->attackerOwnerId));
        }
        $this->publishScavenged($result->scavenger);
    }

    /** The attacker's chain is done, so the Scavenger gets its token now (open-questions.md item 48). */
    public function afterEat(Board $board, int $attackerOwnerId): void
    {
        $scavenged = $this->resolver->scavenge($board, $attackerOwnerId);
        $this->boards->save($board);
        $this->publishScavenged($scavenged);
    }

    private function publishScavenged(?Scavenged $scavenged): void
    {
        if ($scavenged === null) {
            return;
        }
        $this->events->publish(new ScavengerFed($scavenged->animalId, $scavenged->ownerId, $scavenged->storedFat));
        foreach ($scavenged->shared as $given) {
            $this->events->publish(new FoodShared($given));
        }
    }
}
