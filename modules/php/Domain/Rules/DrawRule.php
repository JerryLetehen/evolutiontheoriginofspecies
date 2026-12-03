<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/** @see docs/spec/02-game-loop.md */
final class DrawRule
{
    public const RESTART_HAND = 6;

    /**
     * @param array<int, int> $handCounts
     * @return array<int, int>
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
