<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\HighBodyWeightTarget;

final class HighBodyWeight extends NoHooks
{
    public const ID = 'high_body_weight';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID, foodModifier: 1);
    }

    public function targetRules(): array
    {
        return [new HighBodyWeightTarget()];
    }
}
