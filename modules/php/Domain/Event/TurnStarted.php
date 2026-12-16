<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

final readonly class TurnStarted implements DomainEvent
{
    public function __construct(
        public int $turnNo,
        public int $firstPlayerId,
        /** @var list<int> trait cards shown as used because they rest this turn */
        public array $restingCardIds = [],
    ) {
    }

    public function name(): string
    {
        return 'turn_started';
    }

    public function data(): array
    {
        return ['turn_no' => $this->turnNo, 'first_player_id' => $this->firstPlayerId, 'resting_card_ids' => $this->restingCardIds];
    }
}
