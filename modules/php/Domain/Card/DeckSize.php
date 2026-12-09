<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

use InvalidArgumentException;

/** @see docs/spec/07-cards.md */
final class DeckSize
{
    public const CARDS_PER_SET = 84;
    public const HALF_DECK_PLAYERS = 2;

    public static function sets(int $playerCount): int
    {
        return $playerCount >= 5 ? 2 : 1;
    }

    /** Every card copy count is divided by this. 2 = half deck (2 players only). */
    public static function divisor(int $playerCount, bool $halfDeck): int
    {
        if (!$halfDeck) {
            return 1;
        }
        if ($playerCount !== self::HALF_DECK_PLAYERS) {
            throw new InvalidArgumentException('The half deck is for 2 players only');
        }

        return 2;
    }

    public static function forPlayers(int $playerCount, bool $halfDeck = false): int
    {
        return intdiv(self::sets($playerCount) * self::CARDS_PER_SET, self::divisor($playerCount, $halfDeck));
    }
}
