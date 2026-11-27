<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * Which of a player's animals may take a red token now.
 * Slice 1: the bank has a token and the animal is not FED. Every such option is forced:
 * a player with an unfed animal that can take food must take it (open-questions.md, item 6).
 */
final class FeedingOptions
{
    /** @return list<int> animal ids */
    public function takeFood(Board $board, int $playerId): array
    {
        if ($board->foodBank <= 0) {
            return [];
        }
        $ids = [];
        foreach ($board->animalsOf($playerId) as $animal) {
            if (!$animal->isFed()) {
                $ids[] = $animal->id;
            }
        }

        return $ids;
    }

    /** True if the player must act. Then passing is not allowed. */
    public function hasForcedAction(Board $board, int $playerId): bool
    {
        return $this->takeFood($board, $playerId) !== [];
    }
}
