<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

use LogicException;

/**
 * Which cards go in the deck: one set for 2-4 players, two sets for 5-8 (docs/spec/07-cards.md).
 * Only cards with an enabled face are used. Since slice 8 every trait is on, so the cards make the
 * full deck. Deck-size guard: if they do not (a trait switched off, a card count changed), setup fails
 * instead of starting a game with the wrong deck.
 */
final class DeckBuilder
{
    public function __construct(
        private readonly CardCatalog $catalog,
    ) {
    }

    /** @return array<string, int> card id => number of copies */
    public function build(int $playerCount): array
    {
        $sets = DeckSize::sets($playerCount);
        $deck = [];
        foreach ($this->catalog->playableCards() as $card) {
            $deck[$card->id] = $card->copies * $sets;
        }

        $expected = DeckSize::forPlayers($playerCount);
        if (array_sum($deck) !== $expected) {
            throw new LogicException(sprintf('The deck has %d cards, it must have %d', array_sum($deck), $expected));
        }

        return $deck;
    }
}
