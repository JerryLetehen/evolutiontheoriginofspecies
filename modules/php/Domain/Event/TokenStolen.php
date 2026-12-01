<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/**
 * Piracy: the pirate took a token from the victim (red: it was a red token, else blue) and got 1 blue.
 * outcome: 'food', 'fat' or 'lost' (the pirate could not take the blue token).
 */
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
