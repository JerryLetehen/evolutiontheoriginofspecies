<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/** @see docs/spec/02-game-loop.md */
final class ExtinctionRule
{
    public function reason(Board $board, Animal $animal): string
    {
        return $board->isPoisoned($animal->id) ? 'poisoned' : 'starved';
    }

    /** @return list<Animal> */
    public function doomed(Board $board): array
    {
        return array_values(array_filter(
            $board->animals(),
            static fn (Animal $a): bool => !$a->isFed() || $board->isPoisoned($a->id)
        ));
    }
}
