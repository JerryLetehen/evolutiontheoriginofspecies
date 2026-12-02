<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Placement;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;

final class Parasite extends NoHooks
{
    public const ID = 'parasite';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID, foodModifier: 2, placement: Placement::OpponentAnimal);
    }
}
