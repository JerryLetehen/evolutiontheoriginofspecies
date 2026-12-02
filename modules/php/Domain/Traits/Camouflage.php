<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\CamouflageTarget;

final class Camouflage extends NoHooks
{
    public const ID = 'camouflage';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID);
    }

    public function targetRules(): array
    {
        return [new CamouflageTarget()];
    }
}
