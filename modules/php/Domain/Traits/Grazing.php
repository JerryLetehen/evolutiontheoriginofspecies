<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\GrazingAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;

final class Grazing extends NoHooks
{
    public const ID = 'grazing';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID);
    }

    public function freeActions(FoodGate $gate): array
    {
        return [new GrazingAction($gate)];
    }
}
