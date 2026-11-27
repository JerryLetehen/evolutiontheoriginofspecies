<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * What a player may do in their feeding turn.
 * - Take a red token for an unfed animal. Forced while possible (open-questions.md, item 6).
 * - Attack with an unused, unfed Carnivorous. It may replace the forced take (item 40).
 */
final class FeedingOptions
{
    public function __construct(
        private readonly AttackRule $attackRule = new AttackRule(),
    ) {
    }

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

    /** @return array<int, list<int>> attacker id => target ids, only attackers with a target */
    public function attacks(Board $board, int $playerId): array
    {
        $out = [];
        foreach ($board->animalsOf($playerId) as $animal) {
            $targets = $this->attackRule->targets($board, $animal);
            if ($targets !== []) {
                $out[$animal->id] = $targets;
            }
        }

        return $out;
    }

    public function hasAnyAction(Board $board, int $playerId): bool
    {
        return $this->takeFood($board, $playerId) !== [] || $this->attacks($board, $playerId) !== [];
    }

    /** True if the player must act. Then passing is not allowed. Attacking is never forced. */
    public function hasForcedAction(Board $board, int $playerId): bool
    {
        return $this->takeFood($board, $playerId) !== [];
    }
}
