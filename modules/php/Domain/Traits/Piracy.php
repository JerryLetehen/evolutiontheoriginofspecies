<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\PiracyAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;

final class Piracy extends NoHooks
{
    public const ID = 'piracy';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID);
    }

    public function freeActions(FoodGate $gate): array
    {
        return [new PiracyAction($gate)];
    }
}
