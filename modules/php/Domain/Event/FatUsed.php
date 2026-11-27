<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** An animal turned fat tokens into blue food tokens. auto: the game did it when the player left feeding. */
final readonly class FatUsed implements DomainEvent
{
    public function __construct(
        public int $playerId,
        public int $animalId,
        public int $count,
        public bool $auto,
    ) {
    }

    public function name(): string
    {
        return 'fat_used';
    }

    public function data(): array
    {
        return [
            'player_id' => $this->playerId,
            'animal_id' => $this->animalId,
            'count' => $this->count,
            'auto' => $this->auto,
        ];
    }
}
