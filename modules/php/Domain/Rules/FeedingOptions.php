<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;

/**
 * What a player may do in their feeding turn.
 * - Take a red token for an animal that can take it: food if not FED, fat into an empty Fat Tissue.
 *   Forced while an unfed animal can take it (open-questions.md, items 6 and 34). Fat only is optional.
 * - Attack with an unused Carnivorous that can still take food. It may replace the forced take (item 40).
 * - Use fat of one unfed animal: turn fat tokens into blue tokens. It may replace the forced take too.
 *   Fat use is not "getting food", so food gates (Symbiosis) do not block it.
 * An animal blocked by a food gate cannot take food, so it does not force a take either.
 */
final class FeedingOptions
{
    public function __construct(
        private readonly AttackRule $attackRule = new AttackRule(),
        private readonly FoodGate $gate = new FoodGate(),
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
            if ($this->gate->canReceive($board, $animal)) {
                $ids[] = $animal->id;
            }
        }

        return $ids;
    }

    /** @return array<int, int> animal id => most fat tokens it may use now (never more than it needs) */
    public function fatUses(Board $board, int $playerId): array
    {
        $out = [];
        foreach ($board->animalsOf($playerId) as $animal) {
            $max = min($animal->fatTokens(), $animal->missingFood());
            if ($max > 0) {
                $out[$animal->id] = $max;
            }
        }

        return $out;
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

    /**
     * Keeps the player in the feeding phase. Using fat alone does not: when a player leaves the phase,
     * the game uses the fat for them (FatRule::autoConvert), so nobody waits for a click.
     */
    public function hasAnyAction(Board $board, int $playerId): bool
    {
        return $this->takeFood($board, $playerId) !== [] || $this->attacks($board, $playerId) !== [];
    }

    /** True if the player must act: an unfed animal can take food. Then passing is not allowed. */
    public function hasForcedAction(Board $board, int $playerId): bool
    {
        if ($board->foodBank <= 0) {
            return false;
        }
        foreach ($board->animalsOf($playerId) as $animal) {
            if (!$animal->isFed() && $this->gate->open($board, $animal)) {
                return true;
            }
        }

        return false;
    }
}
