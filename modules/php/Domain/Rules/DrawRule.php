<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * How many cards each player draws (docs/spec/02-game-loop.md, phase 5):
 * 1 + surviving animals, or 6 if the player has no animals and an empty hand.
 */
final class DrawRule
{
    public const RESTART_HAND = 6;

    /**
     * @param array<int, int> $handCounts player id => cards in hand
     * @return array<int, int> player id => cards to draw, starting with the first player, clockwise
     */
    public function cardsToDraw(Board $board, array $handCounts): array
    {
        $out = [];
        foreach ($board->playersFromFirst() as $playerId) {
            $animals = count($board->animalsOf($playerId));
            $hand = $handCounts[$playerId] ?? 0;
            $out[$playerId] = ($animals === 0 && $hand === 0) ? self::RESTART_HAND : 1 + $animals;
        }

        return $out;
    }
}
