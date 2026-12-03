<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;

final class FoodGate
{
    /** @var list<FoodGateRule> */
    private array $rules;

    /** @param list<FoodGateRule>|null $rules */
    public function __construct(?array $rules = null)
    {
        $this->rules = $rules ?? BaseGame::foodGateRules();
    }

    public function canReceive(Board $board, Animal $animal): bool
    {
        return $animal->canReceive() && $this->open($board, $animal);
    }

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
