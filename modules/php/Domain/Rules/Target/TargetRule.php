<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * May this attacker attack this target? (docs/spec/03-traits.md, attack pipeline step 2)
 * Every target rule must allow the attack. One class per trait, so a new trait or extension adds
 * a rule instead of changing shared code.
 */
interface TargetRule
{
    public function allows(Board $board, Animal $attacker, Animal $target): bool;
}
