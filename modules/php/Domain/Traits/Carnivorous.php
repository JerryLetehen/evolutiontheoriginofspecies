<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;

final class Carnivorous extends NoHooks
{
    public const ID = 'carnivorous';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID, foodModifier: 1, excludes: [Scavenger::ID]);
    }
}
