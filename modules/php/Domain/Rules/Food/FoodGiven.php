<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

/** One token that reached an animal. The use case turns each into an event. */
final readonly class FoodGiven
{
    public function __construct(
        public int $animalId,
        public int $ownerId,
        public bool $red,
        /** 'food', 'fat', or 'lost' (only for the first token: the animal could not take it). */
        public string $outcome,
        /** Food bank size right after this token. */
        public int $foodBank,
        /** The pairwise trait that passed it on, null for the first token. */
        public ?string $traitId = null,
        public ?int $linkCardId = null,
        public ?int $fromAnimalId = null,
    ) {
    }
}
