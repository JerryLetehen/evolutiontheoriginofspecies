<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** Final score. discard_count is the tie breaker. */
final readonly class PlayerScored implements DomainEvent
{
    public function __construct(
        public int $playerId,
        public int $score,
        public int $discardCount,
    ) {
    }

    public function name(): string
    {
        return 'player_scored';
    }

    public function data(): array
    {
        return ['player_id' => $this->playerId, 'score' => $this->score, 'discard_count' => $this->discardCount];
    }
}
