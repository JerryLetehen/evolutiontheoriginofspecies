<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** The animal ate a Poisonous animal and dies in this extinction phase. */
final readonly class AttackerPoisoned implements DomainEvent
{
    public function __construct(
        public int $animalId,
        public int $ownerId,
    ) {
    }

    public function name(): string
    {
        return 'attacker_poisoned';
    }

    public function data(): array
    {
        return [
            'animal_id' => $this->animalId,
            'owner_id' => $this->ownerId,
        ];
    }
}
