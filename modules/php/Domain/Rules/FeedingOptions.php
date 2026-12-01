<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\FreeAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;

/**
 * What a player may do in their feeding turn.
 * Closing actions (end the feeding turn, open-questions.md, item 35):
 * - Take a red token for an animal that can take it: food if not FED, fat into an empty Fat Tissue.
 *   Forced while an unfed animal can take it (items 6 and 34). Fat only is optional.
 * - Attack with an unused Carnivorous that can still take food. It may replace the forced take (item 40).
 * - Use fat of one unfed animal: turn fat tokens into blue tokens. It may replace the forced take too.
 *   Fat use is not "getting food", so food gates (Symbiosis) do not block it.
 * Free actions (Grazing, Piracy, Hibernation) do not end the turn. A free action may set a flag on the
 * feeding turn: CLOSE_WITH_FOOD_OR_ATTACK (Piracy) forbids fat use and passing while food or an attack
 * is possible, and ends the turn by itself when neither is.
 */
final class FeedingOptions
{
    /** The feeding turn must close with take food or an attack (Piracy, item 35). */
    public const CLOSE_WITH_FOOD_OR_ATTACK = 'close_with_food_or_attack';

    /** @var list<FreeAction> */
    private array $freeActions;

    private ForcedTake $forced;

    /** @param list<FreeAction>|null $freeActions null = the base game free actions */
    public function __construct(
        private readonly AttackRule $attackRule = new AttackRule(),
        private readonly FoodGate $gate = new FoodGate(),
        ?array $freeActions = null,
    ) {
        $this->forced = new ForcedTake($gate);
        $this->freeActions = $freeActions ?? BaseGame::freeActions($gate);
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
        if ($board->act->has(self::CLOSE_WITH_FOOD_OR_ATTACK)) {
            return [];
        }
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
     * Keeps the player in the feeding phase: food, an attack, or a free action. Using fat alone does not:
     * when a player leaves the phase, the game uses the fat for them (FatRule::autoConvert).
     */
    public function hasAnyAction(Board $board, int $playerId): bool
    {
        return $this->takeFood($board, $playerId) !== []
            || $this->attacks($board, $playerId) !== []
            || $this->hasFreeAction($board, $playerId);
    }

    public function hasFreeAction(Board $board, int $playerId): bool
    {
        foreach ($this->freeActions as $action) {
            if ($action->available($board, $playerId)) {
                return true;
            }
        }

        return false;
    }

    /** True if the player must act: an unfed animal can take food. Then passing is not allowed. */
    public function hasForcedAction(Board $board, int $playerId): bool
    {
        return $this->forced->applies($board, $playerId);
    }

    /** Passing is allowed with no forced take, and, after Piracy, only when no food or attack is possible. */
    public function mayPass(Board $board, int $playerId): bool
    {
        if ($this->hasForcedAction($board, $playerId)) {
            return false;
        }

        return !($board->act->has(self::CLOSE_WITH_FOOD_OR_ATTACK) && $this->foodOrAttack($board, $playerId));
    }

    /**
     * After a free action: does the feeding turn end by itself? Yes after Piracy when no food or attack is
     * possible (item 35), or when nothing at all is left to do. The player has not passed then: they may
     * act again in the next round.
     */
    public function turnOver(Board $board, int $playerId): bool
    {
        if ($board->act->has(self::CLOSE_WITH_FOOD_OR_ATTACK)) {
            return !$this->foodOrAttack($board, $playerId);
        }

        return !$this->foodOrAttack($board, $playerId)
            && $this->fatUses($board, $playerId) === []
            && !$this->hasFreeAction($board, $playerId);
    }

    private function foodOrAttack(Board $board, int $playerId): bool
    {
        return $this->takeFood($board, $playerId) !== [] || $this->attacks($board, $playerId) !== [];
    }
}
