<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

/** What happened when an animal was eaten. The use case turns this into card moves and events. */
final readonly class EatResult
{
    /** @param list<int> $victimCardIds the eaten animal and its trait cards, for the owner's discard pile */
    public function __construct(
        public int $attackerId,
        public int $attackerOwnerId,
        public int $victimId,
        public int $victimOwnerId,
        public array $victimCardIds,
        public int $blueGained,
        public int $fatGained,
        public int $blueLost,
        public bool $attackerPoisoned,
        public ?int $scavengerId,
        public ?int $scavengerOwnerId,
        public bool $scavengerStoredFat = false,
    ) {
    }
}
