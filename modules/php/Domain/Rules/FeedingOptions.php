<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\FreeAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Grazing;

/**
 * @see docs/spec/open-questions.md item 35
 * @see docs/spec/open-questions.md items 6, 34
 * @see docs/spec/open-questions.md item 40
 */
final class FeedingOptions
{
    /** @see docs/spec/open-questions.md item 35 */
    public const CLOSE_WITH_FOOD_OR_ATTACK = 'close_with_food_or_attack';

    /**
     * Set when a closing action (take food, attack, fat conversion) is done.
     * After it the player may only use Grazing, then must end the turn.
     *
     * @see docs/spec/open-questions.md item 35
     */
    public const CLOSED = 'closed';

    /** Set when the player presses End turn after a closing action. */
    public const TURN_ENDED = 'turn_ended';

    /** @var list<FreeAction> */
    private array $freeActions;

    private ForcedTake $forced;

    /** @param list<FreeAction>|null $freeActions */
    public function __construct(
        private readonly AttackRule $attackRule = new AttackRule(),
        private readonly FoodGate $gate = new FoodGate(),
        ?array $freeActions = null,
    ) {
        $this->forced = new ForcedTake($gate);
        $this->freeActions = $freeActions ?? BaseGame::freeActions($gate);
    }

    /** @return list<int> */
    public function takeFood(Board $board, int $playerId): array
    {
        if ($board->foodBank <= 0 || $this->isClosed($board)) {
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

    /** @return array<int, int> */
    public function fatUses(Board $board, int $playerId): array
    {
        if ($board->act->has(self::CLOSE_WITH_FOOD_OR_ATTACK) || $this->isClosed($board)) {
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

    /** @return array<int, list<int>> */
    public function attacks(Board $board, int $playerId): array
    {
        if ($this->isClosed($board)) {
            return [];
        }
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
        return $this->takeFood($board, $playerId) !== []
            || $this->attacks($board, $playerId) !== []
            || $this->hasFreeAction($board, $playerId);
    }

    public function hasFreeAction(Board $board, int $playerId): bool
    {
        $closed = $this->isClosed($board);
        foreach ($this->freeActions as $action) {
            if ($closed && $action->traitId() !== Grazing::ID) {
                continue;
            }
            if ($action->available($board, $playerId)) {
                return true;
            }
        }

        return false;
    }

    public function hasForcedAction(Board $board, int $playerId): bool
    {
        return $this->forced->applies($board, $playerId);
    }

    /** After a closing action only Grazing is left. */
    public function isClosed(Board $board): bool
    {
        return $board->act->has(self::CLOSED);
    }

    /** The turn is closed, Grazing is still possible and the player has not pressed End turn. */
    public function mayContinue(Board $board, int $playerId): bool
    {
        return $this->isClosed($board)
            && !$board->act->has(self::TURN_ENDED)
            && $this->hasFreeAction($board, $playerId);
    }

    /**
     * End turn (after a closing action) or Skip round (only optional moves left).
     * Unlike Pass it does not leave the phase.
     */
    public function mayEndTurn(Board $board, int $playerId): bool
    {
        if ($board->act->has(self::TURN_ENDED)) {
            return false;
        }
        if ($this->isClosed($board)) {
            return $this->hasFreeAction($board, $playerId);
        }

        return $this->mayPass($board, $playerId) && $this->hasAnyAction($board, $playerId);
    }

    /** True when the player has no forced move, so every move left is optional (item 34). */
    private function mayPass(Board $board, int $playerId): bool
    {
        if ($this->isClosed($board)) {
            return false;
        }
        if ($this->hasForcedAction($board, $playerId)) {
            return false;
        }

        return !($board->act->has(self::CLOSE_WITH_FOOD_OR_ATTACK) && $this->foodOrAttack($board, $playerId));
    }

    /** @see docs/spec/open-questions.md item 35 */
    public function turnOver(Board $board, int $playerId): bool
    {
        if ($this->isClosed($board)) {
            return !$this->hasFreeAction($board, $playerId);
        }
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
