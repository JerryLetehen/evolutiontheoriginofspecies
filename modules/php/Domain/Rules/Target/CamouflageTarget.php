<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Camouflage;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\SharpVision;

/** Camouflage: can only be attacked by a Carnivorous with Sharp Vision. */
final class CamouflageTarget implements TargetRule
{
    public function allows(Board $board, Animal $attacker, Animal $target): bool
    {
        return !$target->has(Camouflage::ID) || $attacker->has(SharpVision::ID);
    }
}
