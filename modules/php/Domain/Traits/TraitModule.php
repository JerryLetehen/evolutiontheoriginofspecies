<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\Dice;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\AttackRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\DefenseRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\FreeAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGateRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodShareRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\TargetRule;

/** @see docs/spec/05-architecture.md */
interface TraitModule
{
    public function definition(): TraitDefinition;

    /** @return list<TargetRule> */
    public function targetRules(): array;

    /** @return list<FoodGateRule> */
    public function foodGateRules(): array;

    /** @return list<FoodShareRule> */
    public function foodShareRules(): array;

    /** @return list<FreeAction> */
    public function freeActions(FoodGate $gate): array;

    /** @return list<DefenseRule> */
    public function defenseRules(AttackRule $attackRule, Dice $dice): array;
}
