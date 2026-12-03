<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Burrowing;

/** @see docs/spec/open-questions.md item 28 */
final class BurrowingTarget implements TargetRule
{
    public function allows(Board $board, Animal $attacker, Animal $target): bool
    {
        return !($target->has(Burrowing::ID) && $target->isFed());
    }
}
