<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Port;

/**
 * Cards that are not table rules state: the deck, the hands and the discard piles.
 * Card ids are shared with the Board (an animal's id is its card id).
 */
interface CardZones
{
    /** @return list<int> card ids in the player's hand */
    public function hand(int $playerId): array;

    public function handCount(int $playerId): int;

    /** The card design id (for example 'poisonous__carnivorous'). */
    public function cardType(int $cardId): string;

    /** Moves a card from the hand onto an animal, as a trait. */
    public function toTrait(int $cardId, int $animalId): void;

    public function deckCount(): int;

    /** Moves the top card of the deck to the player's hand. Returns its id, or null if the deck is empty. */
    public function drawOne(int $playerId): ?int;

    /** Moves a card from the hand to the table, as an animal. */
    public function toAnimal(int $cardId, int $playerId): void;

    /** @param list<int> $cardIds cards that go to the owner's discard pile */
    public function discard(array $cardIds, int $ownerId): void;

    public function discardCount(int $playerId): int;
}
