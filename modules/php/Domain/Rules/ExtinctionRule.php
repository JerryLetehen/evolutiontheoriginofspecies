<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/** Extinction phase: every animal that is not FED dies (docs/spec/02-game-loop.md, phase 4). */
final class ExtinctionRule
{
    /** @return list<Animal> */
    public function doomed(Board $board): array
    {
        return array_values(array_filter(
            $board->animals(),
            static fn (Animal $a): bool => !$a->isFed()
        ));
    }
}
