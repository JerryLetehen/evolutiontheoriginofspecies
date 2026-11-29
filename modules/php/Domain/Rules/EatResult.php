<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGiven;

/** What happened when an animal was eaten. The use case turns this into card moves and events. */
final readonly class EatResult
{
    /**
     * @param list<int>       $victimCardIds   the eaten animal, its trait cards and its pairwise cards, for the owner's discard pile
     * @param list<FoodGiven> $shared          tokens the attacker's links passed on
     * @param list<FoodGiven> $scavengerShared tokens the scavenger's links passed on
     */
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
        public array $shared = [],
        public array $scavengerShared = [],
    ) {
    }
}
