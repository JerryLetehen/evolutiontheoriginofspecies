<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/** End of game points (docs/spec/01-overview.md). Slice 1: 2 points per surviving animal. */
final class Scoring
{
    public const POINTS_PER_ANIMAL = 2;

    /** @return array<int, int> player id => points */
    public function score(Board $board): array
    {
        $points = [];
        foreach ($board->players() as $playerId) {
            $points[$playerId] = self::POINTS_PER_ANIMAL * count($board->animalsOf($playerId));
        }

        return $points;
    }
}
