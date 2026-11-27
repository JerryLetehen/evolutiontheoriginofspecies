<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/**
 * A player drew cards in the draw phase. The cards (ids and types) are private to that player:
 * subscribers must only show the count to the others.
 */
final readonly class CardsDealt implements DomainEvent
{
    /** @param list<array{id: int, type: string}> $cards */
    public function __construct(
        public int $playerId,
        public array $cards,
        public int $handCount,
        public int $deckCount,
    ) {
    }

    public function name(): string
    {
        return 'cards_dealt';
    }

    public function data(): array
    {
        return [
            'player_id' => $this->playerId,
            'cards' => $this->cards,
            'count' => count($this->cards),
            'hand_count' => $this->handCount,
            'deck_count' => $this->deckCount,
        ];
    }
}
