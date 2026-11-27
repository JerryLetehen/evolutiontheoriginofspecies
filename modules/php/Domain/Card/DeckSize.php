<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

/** How many cards the deck holds (docs/spec/07-cards.md). */
final class DeckSize
{
    public const CARDS_PER_SET = 84;

    /** 2-4 players use one set, 5-8 players use two sets. */
    public static function sets(int $playerCount): int
    {
        return $playerCount >= 5 ? 2 : 1;
    }

    public static function forPlayers(int $playerCount): int
    {
        return self::sets($playerCount) * self::CARDS_PER_SET;
    }
}
