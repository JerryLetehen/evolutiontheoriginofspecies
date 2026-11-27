<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** reason: 'starved' (later also 'poisoned', 'eaten'). */
final readonly class AnimalDied implements DomainEvent
{
    public function __construct(
        public int $ownerId,
        public int $animalId,
        public string $reason,
    ) {
    }

    public function name(): string
    {
        return 'animal_died';
    }

    public function data(): array
    {
        return ['owner_id' => $this->ownerId, 'animal_id' => $this->animalId, 'reason' => $this->reason];
    }
}
