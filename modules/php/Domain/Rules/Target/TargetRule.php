<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/** @see docs/spec/03-traits.md */
interface TargetRule
{
    public function allows(Board $board, Animal $attacker, Animal $target): bool;
}
