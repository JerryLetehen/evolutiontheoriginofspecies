<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** A Carnivorous attacks an animal. Its Carnivorous is now used for the turn, whatever the result. */
final readonly class AttackStarted implements DomainEvent
{
    public function __construct(
        public int $attackerId,
        public int $attackerOwnerId,
        public int $targetId,
        public int $targetOwnerId,
    ) {
    }

    public function name(): string
    {
        return 'attack_started';
    }

    public function data(): array
    {
        return [
            'attacker_id' => $this->attackerId,
            'attacker_owner_id' => $this->attackerOwnerId,
            'target_id' => $this->targetId,
            'target_owner_id' => $this->targetOwnerId,
        ];
    }
}
