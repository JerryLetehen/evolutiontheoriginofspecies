<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Placement;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\SymbiosisGate;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\SymbiosisTarget;

final class Symbiosis extends NoHooks
{
    public const ID = 'symbiosis';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID, placement: Placement::OwnPair, unique: false, directed: true);
    }

    public function targetRules(): array
    {
        return [new SymbiosisTarget()];
    }

    public function foodGateRules(): array
    {
        return [new SymbiosisGate()];
    }
}
