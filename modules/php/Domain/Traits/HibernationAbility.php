<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\HibernationAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;

final class HibernationAbility extends NoHooks
{
    public const ID = 'hibernation_ability';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID, fedWhenUsed: true);
    }

    public function freeActions(FoodGate $gate): array
    {
        return [new HibernationAction()];
    }
}
