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
