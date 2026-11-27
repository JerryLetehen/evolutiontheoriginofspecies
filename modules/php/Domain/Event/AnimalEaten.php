<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** A Carnivorous ate an animal. blue_lost: tokens the FED attacker could not take. */
final readonly class AnimalEaten implements DomainEvent
{
    public function __construct(
        public int $attackerId,
        public int $attackerOwnerId,
        public int $victimId,
        public int $victimOwnerId,
        public int $blueGained,
        public int $blueLost,
    ) {
    }

    public function name(): string
    {
        return 'animal_eaten';
    }

    public function data(): array
    {
        return [
            'attacker_id' => $this->attackerId,
            'attacker_owner_id' => $this->attackerOwnerId,
            'victim_id' => $this->victimId,
            'victim_owner_id' => $this->victimOwnerId,
            'blue_gained' => $this->blueGained,
            'blue_lost' => $this->blueLost,
        ];
    }
}
