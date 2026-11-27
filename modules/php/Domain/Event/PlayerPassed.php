<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;

/** auto: the game passed for the player, because they had no possible action. */
final readonly class PlayerPassed implements DomainEvent
{
    public function __construct(
        public int $playerId,
        public Phase $phase,
        public bool $auto = false,
    ) {
    }

    public function name(): string
    {
        return 'player_passed';
    }

    public function data(): array
    {
        return ['player_id' => $this->playerId, 'phase' => $this->phase->value, 'auto' => $this->auto];
    }
}
