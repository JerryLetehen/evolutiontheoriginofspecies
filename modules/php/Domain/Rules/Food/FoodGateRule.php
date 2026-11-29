<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/** May this animal get a food token right now? A trait that blocks food (Symbiosis) implements it. */
interface FoodGateRule
{
    public function allows(Board $board, Animal $animal): bool;
}
