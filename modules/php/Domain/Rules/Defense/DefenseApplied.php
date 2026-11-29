<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

/** What happened when a defense was used. The use case turns this into card moves and an event. */
final readonly class DefenseApplied
{
    public function __construct(
        public string $traitId,
        /** The defense trait card. */
        public int $cardId,
        /** The card is still on the animal and now turned (used this turn). */
        public bool $cardUsed,
        public int $animalId,
        public int $ownerId,
        /** Food need of the animal after the defense (a dropped trait may change it). */
        public int $foodNeed,
        public int $attackerId,
        public int $attackerOwnerId,
        public DefenseResult $result,
        public int $blueGained = 0,
        public int $fatGained = 0,
        public int $blueLost = 0,
        /** Trait id of the dropped card, if any. */
        public ?string $droppedTraitId = null,
        /** @var list<\Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGiven> tokens the attacker's links passed on */
        public array $shared = [],
    ) {
    }
}
