<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGiven;

final readonly class EatResult
{
    /**
     * @param list<int> $victimCardIds
     * @param list<FoodGiven> $shared
     * @param list<FoodGiven> $scavengerShared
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
