<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

use LogicException;

/**
 * Which cards go in the deck: one set for 2-4 players, two sets for 5-8 (docs/spec/07-cards.md).
 * Only cards with an enabled face are used. While some traits are off, the rest of the deck is
 * filled with blank cards, so the deck always has the real size.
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

        $filler = DeckSize::forPlayers($playerCount) - array_sum($deck);
        if ($filler < 0) {
            throw new LogicException('The enabled cards are more than one set holds');
        }
        if ($filler > 0) {
            $deck[CardCatalog::BLANK] = $filler;
        }

        return $deck;
    }
}
