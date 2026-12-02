<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\Dice;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\AttackRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\MimicryDefense;

final class Mimicry extends NoHooks
{
    public const ID = 'mimicry';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID);
    }

    public function defenseRules(AttackRule $attackRule, Dice $dice): array
    {
        return [new MimicryDefense($attackRule)];
    }
}
