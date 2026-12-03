<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * @see docs/spec/01-overview.md
 * @see docs/spec/open-questions.md item 37
 * @see docs/spec/open-questions.md item 7
 */
final class Scoring
{
    public const POINTS_PER_ANIMAL = 2;
    public const POINTS_PER_TRAIT = 1;

    /** @return array<int, int> */
    public function score(Board $board): array
    {
        $points = [];
        foreach ($board->players() as $playerId) {
            $total = 0;
            foreach ($board->animalsOf($playerId) as $animal) {
                $total += self::POINTS_PER_ANIMAL;
                foreach ($animal->traits() as $trait) {
                    $total += self::POINTS_PER_TRAIT + $trait->foodModifier;
                }
            }
            $total += self::POINTS_PER_TRAIT * count($board->linksOwnedBy($playerId));
            $points[$playerId] = $total;
        }

        return $points;
    }
}
