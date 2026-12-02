<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;

final class Scavenger extends NoHooks
{
    public const ID = 'scavenger';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID, excludes: [Carnivorous::ID]);
    }
}
