<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * Automatic fat use (open-questions.md, items 27 and 33): when a player leaves the feeding phase,
 * every unfed animal of theirs that has enough fat to become FED uses just the fat it needs.
 * An animal whose fat is not enough uses nothing.
 */
final class FatRule
{
    /** @return array<int, int> animal id => fat tokens used */
    public function autoConvert(Board $board, int $playerId): array
    {
        $used = [];
        foreach ($board->animalsOf($playerId) as $animal) {
            $missing = $animal->missingFood();
            if ($missing > 0 && $animal->fatTokens() >= $missing) {
                $animal->useFat($missing);
                $used[$animal->id] = $missing;
            }
        }

        return $used;
    }
}
