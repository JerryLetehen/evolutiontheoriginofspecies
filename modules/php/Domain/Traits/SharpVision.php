<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;

final class SharpVision extends NoHooks
{
    public const ID = 'sharp_vision';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID);
    }
}
