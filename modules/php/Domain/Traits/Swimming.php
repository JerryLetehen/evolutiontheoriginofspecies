<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\SwimmingTarget;

final class Swimming extends NoHooks
{
    public const ID = 'swimming';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID);
    }

    public function targetRules(): array
    {
        return [new SwimmingTarget()];
    }
}
