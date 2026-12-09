<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

use LogicException;

/** @see docs/spec/07-cards.md */
final class DeckBuilder
{
    public function __construct(
        private readonly CardCatalog $catalog,
    ) {
    }

    /** @return array<string, int> */
    public function build(int $playerCount, bool $halfDeck = false): array
    {
        $sets = DeckSize::sets($playerCount);
        $divisor = DeckSize::divisor($playerCount, $halfDeck);
        $deck = [];
        foreach ($this->catalog->playableCards() as $card) {
            $total = $card->copies * $sets;
            if ($total % $divisor !== 0) {
                throw new LogicException(sprintf('Card %s has %d copies, it cannot be divided by %d', $card->id, $total, $divisor));
            }
            $deck[$card->id] = intdiv($total, $divisor);
        }

        $expected = DeckSize::forPlayers($playerCount, $halfDeck);
        if (array_sum($deck) !== $expected) {
            throw new LogicException(sprintf('The deck has %d cards, it must have %d', array_sum($deck), $expected));
        }

        return $deck;
    }
}
