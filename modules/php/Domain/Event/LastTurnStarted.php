<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** The deck ran out in the draw phase, so the next turn is the last one. */
final readonly class LastTurnStarted implements DomainEvent
{
    public function __construct(
        public int $turnNo,
    ) {
    }

    public function name(): string
    {
        return 'last_turn_started';
    }

    public function data(): array
    {
        return ['turn_no' => $this->turnNo];
    }
}
