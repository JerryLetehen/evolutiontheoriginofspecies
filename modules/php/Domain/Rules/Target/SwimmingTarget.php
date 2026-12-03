<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Swimming;

final class SwimmingTarget implements TargetRule
{
    public function allows(Board $board, Animal $attacker, Animal $target): bool
    {
        return $attacker->has(Swimming::ID) === $target->has(Swimming::ID);
    }
}
