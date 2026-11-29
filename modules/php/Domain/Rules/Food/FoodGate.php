<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;

/**
 * Can the animal take one more token now? It needs room (not FED, or an empty Fat Tissue),
 * and every food gate rule must allow it. Every place that gives food asks this.
 */
final class FoodGate
{
    /** @var list<FoodGateRule> */
    private array $rules;

    /** @param list<FoodGateRule>|null $rules null = the base game rules */
    public function __construct(?array $rules = null)
    {
        $this->rules = $rules ?? BaseGame::foodGateRules();
    }

    public function canReceive(Board $board, Animal $animal): bool
    {
        return $animal->canReceive() && $this->open($board, $animal);
    }

    /** True if no gate blocks the animal (room is not checked). */
    public function open(Board $board, Animal $animal): bool
    {
        foreach ($this->rules as $rule) {
            if (!$rule->allows($board, $animal)) {
                return false;
            }
        }

        return true;
    }
}
