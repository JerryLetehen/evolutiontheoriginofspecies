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

/**
 * Moves a pending attack on until the defender must choose, or the attack is over.
 * Shared by Attack (the attacker starts it) and Defend (the defender answers).
 * Each step is saved before its event is published, because subscribers read the saved board.
 */
final class AttackFlow
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly CardZones $cards,
        private readonly EventBus $events,
        private readonly AttackResolver $resolver,
    ) {
    }

    /**
     * Applies a defense when it is the only one and has one choice: nothing to decide.
     * If no defense is left, the target is eaten.
     * Returns the defender's player id if they must answer, null when the attack is over.
     */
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
        if ($result->scavengerId !== null) {
            $this->events->publish(new ScavengerFed($result->scavengerId, (int) $result->scavengerOwnerId, $result->scavengerStoredFat));
            foreach ($result->scavengerShared as $given) {
                $this->events->publish(new FoodShared($given));
            }
        }
    }
}
