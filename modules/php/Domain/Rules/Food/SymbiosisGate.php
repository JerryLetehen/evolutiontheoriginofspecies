<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Symbiosis;

/**
 * Symbiosis: the protected animal (animalB of the link) gets red or blue tokens only after its
 * symbiont (animalA) is FED. Checked at the moment the token arrives (open-questions.md, item 36).
 */
final class SymbiosisGate implements FoodGateRule
{
    public function allows(Board $board, Animal $animal): bool
    {
        foreach ($board->linksOf($animal->id) as $link) {
            if ($link->traitId === Symbiosis::ID && $link->animalB === $animal->id && !$board->animal($link->animalA)->isFed()) {
                return false;
            }
        }

        return true;
    }
}
