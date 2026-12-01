<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\Dice;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\AttackRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\DefenseOrder;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\DefenseRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\Mimicry;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\Running;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\TailLoss;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\CommunicationShare;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\CooperationShare;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGateRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodShareRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\SymbiosisGate;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\FreeAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\Grazing;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\Hibernation;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\Piracy;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\ForcedTake;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\BurrowingTarget;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\CamouflageTarget;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\HighBodyWeightTarget;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\SwimmingTarget;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\SymbiosisTarget;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\TargetRule;

/**
 * Card and trait data of the base game (docs/spec/03-traits.md, 07-cards.md).
 * Ids never change once the game is live: they are stored in running games.
 */
final class BaseGame
{
    /**
     * Traits that are switched on in the current slice (docs/spec/12-implementation-plan.md).
     * The last slice lists every trait here and removes the blank filler.
     */
    public const ENABLED_TRAITS = [
        'carnivorous', 'poisonous', 'scavenger', 'fat_tissue',
        'sharp_vision', 'camouflage', 'swimming', 'high_body_weight', 'burrowing',
        'running', 'tail_loss', 'mimicry',
        'communication', 'cooperation', 'symbiosis',
        'grazing', 'piracy', 'hibernation_ability',
    ];

    public static function catalog(): CardCatalog
    {
        return new CardCatalog(self::cards(), self::traits(), self::ENABLED_TRAITS);
    }

    /**
     * Who may attack whom. Each rule reads only its own trait; a rule for a trait that is not on the
     * table simply allows everything, so the list does not depend on which traits are switched on.
     *
     * @return list<TargetRule>
     */
    public static function targetRules(): array
    {
        return [
            new CamouflageTarget(),
            new SwimmingTarget(),
            new HighBodyWeightTarget(),
            new BurrowingTarget(),
            new SymbiosisTarget(),
        ];
    }

    /**
     * Who may get food right now (Symbiosis blocks the protected animal until the symbiont is FED).
     *
     * @return list<FoodGateRule>
     */
    public static function foodGateRules(): array
    {
        return [new SymbiosisGate()];
    }

    /**
     * Pairwise traits that pass food on. When more than one would fire from one token, the owner picks
     * the order (open-questions.md, item 48). This list order is the default for a player who left.
     *
     * @return list<FoodShareRule>
     */
    public static function foodShareRules(): array
    {
        return [new CommunicationShare(), new CooperationShare()];
    }

    /**
     * Feeding actions that do not end the feeding turn (open-questions.md, item 35).
     *
     * @return list<FreeAction>
     */
    public static function freeActions(FoodGate $gate = new FoodGate()): array
    {
        return [new Grazing(new ForcedTake($gate)), new Piracy(), new Hibernation()];
    }

    /**
     * Defenses of the base game. The order comes from defenseOrder().
     *
     * @return list<DefenseRule>
     */
    public static function defenseRules(AttackRule $attackRule, Dice $dice): array
    {
        return [
            new Mimicry($attackRule),
            new Running($dice),
            new TailLoss(),
        ];
    }

    /**
     * Mimicry runs first. The owner picks the order of Running and Tail Loss. Every usable defense
     * must be used (open-questions.md, items 14, 29, 32).
     */
    public static function defenseOrder(): DefenseOrder
    {
        return new DefenseOrder(
            first: [Mimicry::ID],
            anyOrder: [Running::ID, TailLoss::ID],
        );
    }

    /** @return list<TraitDefinition> */
    public static function traits(): array
    {
        return [
            new TraitDefinition('carnivorous', foodModifier: 1, excludes: ['scavenger']),
            new TraitDefinition('fat_tissue', unique: false),
            new TraitDefinition('high_body_weight', foodModifier: 1),
            new TraitDefinition('burrowing'),
            new TraitDefinition('sharp_vision'),
            new TraitDefinition('camouflage'),
            new TraitDefinition('swimming'),
            new TraitDefinition('running'),
            new TraitDefinition('mimicry'),
            new TraitDefinition('tail_loss'),
            new TraitDefinition('poisonous'),
            new TraitDefinition('grazing'),
            new TraitDefinition('piracy'),
            new TraitDefinition('scavenger', excludes: ['carnivorous']),
            new TraitDefinition('hibernation_ability', fedWhenUsed: true),
            new TraitDefinition('parasite', foodModifier: 2, placement: Placement::OpponentAnimal),
            new TraitDefinition('communication', placement: Placement::OwnPair, unique: false),
            new TraitDefinition('cooperation', placement: Placement::OwnPair, unique: false),
            new TraitDefinition('symbiosis', placement: Placement::OwnPair, unique: false, directed: true),
        ];
    }

    /** @return list<CardDefinition> one set, 84 cards */
    public static function cards(): array
    {
        return [
            new CardDefinition('camouflage__fat_tissue', 'camouflage', 'fat_tissue', 4),
            new CardDefinition('burrowing__fat_tissue', 'burrowing', 'fat_tissue', 4),
            new CardDefinition('sharp_vision__fat_tissue', 'sharp_vision', 'fat_tissue', 4),
            new CardDefinition('symbiosis', 'symbiosis', null, 4),
            new CardDefinition('piracy', 'piracy', null, 4),
            new CardDefinition('grazing__fat_tissue', 'grazing', 'fat_tissue', 4),
            new CardDefinition('tail_loss', 'tail_loss', null, 4),
            new CardDefinition('hibernation_ability__carnivorous', 'hibernation_ability', 'carnivorous', 4),
            new CardDefinition('poisonous__carnivorous', 'poisonous', 'carnivorous', 4),
            new CardDefinition('communication__carnivorous', 'communication', 'carnivorous', 4),
            new CardDefinition('scavenger', 'scavenger', null, 4),
            new CardDefinition('running', 'running', null, 4),
            new CardDefinition('mimicry', 'mimicry', null, 4),
            new CardDefinition('swimming', 'swimming', null, 8),
            new CardDefinition('parasite__fat_tissue', 'parasite', 'fat_tissue', 4),
            new CardDefinition('parasite__carnivorous', 'parasite', 'carnivorous', 4),
            new CardDefinition('cooperation__fat_tissue', 'cooperation', 'fat_tissue', 4),
            new CardDefinition('cooperation__carnivorous', 'cooperation', 'carnivorous', 4),
            new CardDefinition('high_body_weight__fat_tissue', 'high_body_weight', 'fat_tissue', 4),
            new CardDefinition('high_body_weight__carnivorous', 'high_body_weight', 'carnivorous', 4),
        ];
    }
}
