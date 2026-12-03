<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/** @see docs/spec/open-questions.md items 27, 33 */
final class FatRule
{
    /** @return array<int, int> */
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
