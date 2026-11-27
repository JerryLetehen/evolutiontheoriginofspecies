<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/**
 * A player drew cards in the draw phase. card_ids are private to that player:
 * subscribers must only show the count to the others.
 */
final readonly class CardsDealt implements DomainEvent
{
    /** @param list<int> $cardIds */
    public function __construct(
        public int $playerId,
        public array $cardIds,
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
            'card_ids' => $this->cardIds,
            'count' => count($this->cardIds),
            'hand_count' => $this->handCount,
            'deck_count' => $this->deckCount,
        ];
    }
}
