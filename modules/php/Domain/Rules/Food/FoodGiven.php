<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

final readonly class FoodGiven
{
    public function __construct(
        public int $animalId,
        public int $ownerId,
        public bool $red,
        public string $outcome,
        public int $foodBank,
        public ?string $traitId = null,
        public ?int $linkCardId = null,
        public ?int $fromAnimalId = null,
    ) {
    }
}
