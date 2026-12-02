<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\Dice;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\AttackRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;

/** Empty hook lists. A trait module overrides only the hooks it has. */
abstract class NoHooks implements TraitModule
{
    public function targetRules(): array
    {
        return [];
    }

    public function foodGateRules(): array
    {
        return [];
    }

    public function foodShareRules(): array
    {
        return [];
    }

    public function freeActions(FoodGate $gate): array
    {
        return [];
    }

    public function defenseRules(AttackRule $attackRule, Dice $dice): array
    {
        return [];
    }
}
