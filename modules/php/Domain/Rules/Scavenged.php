<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGiven;

/** A Scavenger got the token of an eaten animal. @see docs/spec/open-questions.md items 39, 43 */
final readonly class Scavenged
{
    /** @param list<FoodGiven> $shared */
    public function __construct(
        public int $animalId,
        public int $ownerId,
        public bool $storedFat,
        public array $shared = [],
    ) {
    }
}
