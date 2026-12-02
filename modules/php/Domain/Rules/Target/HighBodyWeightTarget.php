<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\HighBodyWeight;

/** High Body Weight: can only be attacked by a Carnivorous with High Body Weight. */
final class HighBodyWeightTarget implements TargetRule
{
    public function allows(Board $board, Animal $attacker, Animal $target): bool
    {
        return !$target->has(HighBodyWeight::ID) || $attacker->has(HighBodyWeight::ID);
    }
}
