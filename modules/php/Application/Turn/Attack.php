<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\AnimalEaten;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\AttackerPoisoned;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\ScavengerFed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Predation;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Feeding: attack with a Carnivorous instead of taking a token (a closing action).
 * The eaten animal and its trait cards go to its owner's discard pile.
 */
final class Attack
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly CardZones $cards,
        private readonly EventBus $events,
        private readonly FeedingOptions $options,
        private readonly Predation $predation,
    ) {
    }

    /** @return array<int, list<int>> attacker id => target ids (for getArgs) */
    public function options(int $playerId): array
    {
        return $this->options->attacks($this->boards->load(), $playerId);
    }

    public function run(int $playerId, int $attackerId, int $targetId): void
    {
        $board = $this->boards->load();
        if (!$board->hasAnimal($attackerId) || $board->animal($attackerId)->ownerId !== $playerId) {
            throw new RuleViolation(RuleViolation::ATTACK_NOT_ALLOWED);
        }

        $result = $this->predation->eat($board, $attackerId, $targetId);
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
        if ($result->attackerPoisoned) {
            $this->events->publish(new AttackerPoisoned($result->attackerId, $result->attackerOwnerId));
        }
        if ($result->scavengerId !== null) {
            $this->events->publish(new ScavengerFed($result->scavengerId, (int) $result->scavengerOwnerId, $result->scavengerStoredFat));
        }
    }
}
