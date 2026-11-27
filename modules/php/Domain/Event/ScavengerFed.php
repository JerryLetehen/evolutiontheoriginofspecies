<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** A Scavenger got 1 blue token because another animal was eaten. */
final readonly class ScavengerFed implements DomainEvent
{
    public function __construct(
        public int $animalId,
        public int $ownerId,
        public bool $toFat = false,
    ) {
    }

    public function name(): string
    {
        return 'scavenger_fed';
    }

    public function data(): array
    {
        return [
            'animal_id' => $this->animalId,
            'owner_id' => $this->ownerId,
            'to_fat' => $this->toFat,
        ];
    }
}
