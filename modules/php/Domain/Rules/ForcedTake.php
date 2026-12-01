<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;

/**
 * Must the player take food? Yes while the food bank has a token and one of their animals is not FED
 * and may eat now (open-questions.md, items 6 and 34). An animal blocked by a food gate (Symbiosis)
 * cannot eat, so it does not force a take.
 */
final class ForcedTake
{
    public function __construct(
        private readonly FoodGate $gate = new FoodGate(),
    ) {
    }

    public function applies(Board $board, int $playerId): bool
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
