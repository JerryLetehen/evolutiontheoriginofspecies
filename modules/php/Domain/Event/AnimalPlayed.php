<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

final readonly class AnimalPlayed implements DomainEvent
{
    public function __construct(
        public int $playerId,
        public int $animalId,
        public int $position,
    ) {
    }

    public function name(): string
    {
        return 'animal_played';
    }

    public function data(): array
    {
        return ['player_id' => $this->playerId, 'animal_id' => $this->animalId, 'position' => $this->position];
    }
}
