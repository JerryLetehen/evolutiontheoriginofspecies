<?php

declare(strict_types=1);

namespace Tests\Support;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use LogicException;

/** Deck, hands and discard piles in memory. The deck is a list, top card first. */
final class InMemoryCardZones implements CardZones
{
    /** @var list<int> */
    public array $deck;

    /** @var array<int, list<int>> player id => card ids */
    public array $hands = [];

    /** @var array<int, list<int>> owner id => card ids */
    public array $animals = [];

    /** @var array<int, list<int>> owner id => card ids */
    public array $discards = [];

    /** @var array<int, list<int>> animal id => trait card ids */
    public array $traits = [];

    /** @var array<int, string> card id => type. Missing cards are 'blank'. */
    public array $types = [];

    /** @param list<int> $deck */
    public function __construct(array $deck = [])
    {
        $this->deck = $deck;
    }

    /** Builds a deck of card ids 1..$size. */
    public static function withDeck(int $size): self
    {
        return new self($size > 0 ? range(1, $size) : []);
    }

    /** Test helper: draws $n cards for each player, like the setup does. */
    public function dealStart(array $playerIds, int $n): void
    {
        foreach ($playerIds as $playerId) {
            for ($i = 0; $i < $n; $i++) {
                $this->drawOne($playerId);
            }
        }
    }

    public function hand(int $playerId): array
    {
        return $this->hands[$playerId] ?? [];
    }

    public function handCount(int $playerId): int
    {
        return count($this->hand($playerId));
    }

    public function cardType(int $cardId): string
    {
        return $this->types[$cardId] ?? 'blank';
    }

    public function toTrait(int $cardId, int $animalId): void
    {
        foreach ($this->hands as $player => $hand) {
            $index = array_search($cardId, $hand, true);
            if ($index !== false) {
                array_splice($hand, $index, 1);
                $this->hands[$player] = $hand;
                $this->traits[$animalId][] = $cardId;

                return;
            }
        }
        throw new LogicException("Card $cardId is in no hand");
    }

    public function deckCount(): int
    {
        return count($this->deck);
    }

    public function drawOne(int $playerId): ?int
    {
        $card = array_shift($this->deck);
        if ($card === null) {
            return null;
        }
        $this->hands[$playerId][] = $card;

        return $card;
    }

    public function toAnimal(int $cardId, int $playerId): void
    {
        $hand = $this->hand($playerId);
        $index = array_search($cardId, $hand, true);
        if ($index === false) {
            throw new LogicException("Card $cardId is not in the hand of $playerId");
        }
        array_splice($hand, $index, 1);
        $this->hands[$playerId] = $hand;
        $this->animals[$playerId][] = $cardId;
    }

    public function discard(array $cardIds, int $ownerId): void
    {
        foreach ($cardIds as $cardId) {
            foreach ($this->animals as $owner => $cards) {
                $this->animals[$owner] = array_values(array_diff($cards, [$cardId]));
            }
            foreach ($this->traits as $animal => $cards) {
                $this->traits[$animal] = array_values(array_diff($cards, [$cardId]));
            }
            $this->discards[$ownerId][] = $cardId;
        }
    }

    public function discardCount(int $playerId): int
    {
        return count($this->discards[$playerId] ?? []);
    }
}
