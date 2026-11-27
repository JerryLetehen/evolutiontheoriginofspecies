<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * Swimming: a swimmer can only be attacked by a swimming Carnivorous, and a swimming Carnivorous
 * can only attack a swimmer. So both have it, or neither.
 */
final class SwimmingTarget implements TargetRule
{
    public function allows(Board $board, Animal $attacker, Animal $target): bool
    {
        return $attacker->has('swimming') === $target->has('swimming');
    }
}
