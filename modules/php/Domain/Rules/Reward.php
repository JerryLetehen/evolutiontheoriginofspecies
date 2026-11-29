<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGiven;

/** Blue tokens an attacker got: as food, as fat, lost, and the ones its links passed on. */
final readonly class Reward
{
    /** @param list<FoodGiven> $shared */
    public function __construct(
        public int $food,
        public int $fat,
        public int $lost,
        public array $shared = [],
    ) {
    }
}
