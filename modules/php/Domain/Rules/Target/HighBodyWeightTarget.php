<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/** High Body Weight: can only be attacked by a Carnivorous with High Body Weight. */
final class HighBodyWeightTarget implements TargetRule
{
    public function allows(Board $board, Animal $attacker, Animal $target): bool
    {
        return !$target->has('high_body_weight') || $attacker->has('high_body_weight');
    }
}
