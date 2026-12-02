<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Burrowing;

/**
 * Burrowing: cannot be attacked while it is FED. Fat tokens alone do not count as FED
 * (open-questions.md, item 28). Hibernation will count once it exists (slice 7).
 */
final class BurrowingTarget implements TargetRule
{
    public function allows(Board $board, Animal $attacker, Animal $target): bool
    {
        return !($target->has(Burrowing::ID) && $target->isFed());
    }
}
