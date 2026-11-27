<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga;

use Bga\GameFramework\Components\Deck;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;

/**
 * Cards in the BGA Deck component (table `card`).
 * Locations: deck, hand (arg = player), animal (arg = owner), trait (arg = animal id), discard (arg = owner).
 */
final class BgaCardZones implements CardZones
{
    public const DECK = 'deck';
    public const HAND = 'hand';
    public const ANIMAL = 'animal';
    public const TRAIT = 'trait';
    public const DISCARD = 'discard';

    public function __construct(
        private readonly Deck $deck,
    ) {
    }

    public function hand(int $playerId): array
    {
        return array_values(array_map(
            static fn (array $card): int => (int) $card['id'],
            $this->deck->getCardsInLocation(self::HAND, $playerId)
        ));
    }

    public function handCount(int $playerId): int
    {
        return (int) $this->deck->countCardInLocation(self::HAND, $playerId);
    }

    public function cardType(int $cardId): string
    {
        $card = $this->deck->getCard($cardId);

        return $card === null ? '' : (string) $card['type'];
    }

    public function toTrait(int $cardId, int $animalId): void
    {
        $this->deck->moveCard($cardId, self::TRAIT, $animalId);
    }

    public function deckCount(): int
    {
        return (int) $this->deck->countCardInLocation(self::DECK);
    }

    public function drawOne(int $playerId): ?int
    {
        $card = $this->deck->pickCard(self::DECK, $playerId);

        return $card === null ? null : (int) $card['id'];
    }

    public function toAnimal(int $cardId, int $playerId): void
    {
        $this->deck->moveCard($cardId, self::ANIMAL, $playerId);
    }

    public function discard(array $cardIds, int $ownerId): void
    {
        if ($cardIds !== []) {
            $this->deck->moveCards($cardIds, self::DISCARD, $ownerId);
        }
    }

    public function discardCount(int $playerId): int
    {
        return (int) $this->deck->countCardInLocation(self::DISCARD, $playerId);
    }
}
