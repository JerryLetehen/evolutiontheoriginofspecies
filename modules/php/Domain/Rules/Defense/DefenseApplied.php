<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

final readonly class DefenseApplied
{
    public function __construct(
        public string $traitId,
        public int $cardId,
        public bool $cardUsed,
        public int $animalId,
        public int $ownerId,
        public int $foodNeed,
        public int $attackerId,
        public int $attackerOwnerId,
        public DefenseResult $result,
        public int $blueGained = 0,
        public int $fatGained = 0,
        public int $blueLost = 0,
        public ?string $droppedTraitId = null,
        /** @var list<\Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGiven> */
        public array $shared = [],
    ) {
    }
}
