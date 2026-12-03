<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

final readonly class TokenStolen implements DomainEvent
{
    public function __construct(
        public int $playerId,
        public int $pirateId,
        public int $cardId,
        public int $victimId,
        public int $victimOwnerId,
        public bool $red,
        public string $outcome,
    ) {
    }

    public function name(): string
    {
        return 'token_stolen';
    }

    public function data(): array
    {
        return [
            'player_id' => $this->playerId,
            'pirate_id' => $this->pirateId,
            'card_id' => $this->cardId,
            'victim_id' => $this->victimId,
            'victim_owner_id' => $this->victimOwnerId,
            'red' => $this->red,
            'outcome' => $this->outcome,
        ];
    }
}
