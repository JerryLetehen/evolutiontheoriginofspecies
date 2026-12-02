<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\Dice;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\AttackRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\DefenseOrder;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\DefenseRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\FreeAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGateRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodShareRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\TargetRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Burrowing;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Camouflage;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Carnivorous;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Communication;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Cooperation;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\FatTissue;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Grazing;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\HibernationAbility;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\HighBodyWeight;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Mimicry;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Parasite;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Piracy;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Poisonous;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Running;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Scavenger;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\SharpVision;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Swimming;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Symbiosis;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\TailLoss;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\TraitModule;

/**
 * Card and trait data of the base game (docs/spec/03-traits.md, 07-cards.md).
 * Ids never change once the game is live: they are stored in running games.
 */
final class BaseGame
{
    /**
     * Traits that are switched on. Since slice 8 this is every trait of the base game, so the deck has
     * no filler (docs/spec/12-implementation-plan.md). An extension may switch its own traits on.
     */
    public const ENABLED_TRAITS = [
        Carnivorous::ID, Poisonous::ID, Scavenger::ID, FatTissue::ID,
        SharpVision::ID, Camouflage::ID, Swimming::ID, HighBodyWeight::ID, Burrowing::ID,
        Running::ID, TailLoss::ID, Mimicry::ID,
        Communication::ID, Cooperation::ID, Symbiosis::ID,
        Grazing::ID, Piracy::ID, HibernationAbility::ID,
        Parasite::ID,
    ];

    public static function catalog(): CardCatalog
    {
        return new CardCatalog(self::cards(), self::traits(), self::ENABLED_TRAITS);
    }

    /**
     * Base game traits, one class each (refactor R1). This order is the order of every hook list built
     * from it, so it is also the default order of food share rules for a player who left (item 48).
     *
     * @return list<TraitModule>
     */
    public static function traitModules(): array
    {
        return [
            new Carnivorous(), new FatTissue(), new HighBodyWeight(), new Burrowing(), new SharpVision(),
            new Camouflage(), new Swimming(), new Running(), new Mimicry(), new TailLoss(), new Poisonous(),
            new Grazing(), new Piracy(), new Scavenger(), new HibernationAbility(), new Parasite(),
            new Communication(), new Cooperation(), new Symbiosis(),
        ];
    }

    /**
     * Who may attack whom. Each rule reads only its own trait; a rule for a trait that is not on the
     * table simply allows everything, so the list does not depend on which traits are switched on.
     *
     * @return list<TargetRule>
     */
    public static function targetRules(): array
    {
        return self::collect(static fn (TraitModule $m): array => $m->targetRules());
    }

    /**
     * Who may get food right now (Symbiosis blocks the protected animal until the symbiont is FED).
     *
     * @return list<FoodGateRule>
     */
    public static function foodGateRules(): array
    {
        return self::collect(static fn (TraitModule $m): array => $m->foodGateRules());
    }

    /**
     * Pairwise traits that pass food on. When more than one would fire from one token, the owner picks
     * the order (open-questions.md, item 48). This list order is the default for a player who left.
     *
     * @return list<FoodShareRule>
     */
    public static function foodShareRules(): array
    {
        return self::collect(static fn (TraitModule $m): array => $m->foodShareRules());
    }

    /**
     * Feeding actions that do not end the feeding turn (open-questions.md, item 35).
     *
     * @return list<FreeAction>
     */
    public static function freeActions(FoodGate $gate = new FoodGate()): array
    {
        return self::collect(static fn (TraitModule $m): array => $m->freeActions($gate));
    }

    /**
     * Defenses of the base game. The order comes from defenseOrder().
     *
     * @return list<DefenseRule>
     */
    public static function defenseRules(AttackRule $attackRule, Dice $dice): array
    {
        return self::collect(static fn (TraitModule $m): array => $m->defenseRules($attackRule, $dice));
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
        return array_map(static fn (TraitModule $m): TraitDefinition => $m->definition(), self::traitModules());
    }

    /** @return list<CardDefinition> one set, 84 cards */
    public static function cards(): array
    {
        return [
            new CardDefinition('camouflage__fat_tissue', Camouflage::ID, FatTissue::ID, 4),
            new CardDefinition('burrowing__fat_tissue', Burrowing::ID, FatTissue::ID, 4),
            new CardDefinition('sharp_vision__fat_tissue', SharpVision::ID, FatTissue::ID, 4),
            new CardDefinition('symbiosis', Symbiosis::ID, null, 4),
            new CardDefinition('piracy', Piracy::ID, null, 4),
            new CardDefinition('grazing__fat_tissue', Grazing::ID, FatTissue::ID, 4),
            new CardDefinition('tail_loss', TailLoss::ID, null, 4),
            new CardDefinition('hibernation_ability__carnivorous', HibernationAbility::ID, Carnivorous::ID, 4),
            new CardDefinition('poisonous__carnivorous', Poisonous::ID, Carnivorous::ID, 4),
            new CardDefinition('communication__carnivorous', Communication::ID, Carnivorous::ID, 4),
            new CardDefinition('scavenger', Scavenger::ID, null, 4),
            new CardDefinition('running', Running::ID, null, 4),
            new CardDefinition('mimicry', Mimicry::ID, null, 4),
            new CardDefinition('swimming', Swimming::ID, null, 8),
            new CardDefinition('parasite__fat_tissue', Parasite::ID, FatTissue::ID, 4),
            new CardDefinition('parasite__carnivorous', Parasite::ID, Carnivorous::ID, 4),
            new CardDefinition('cooperation__fat_tissue', Cooperation::ID, FatTissue::ID, 4),
            new CardDefinition('cooperation__carnivorous', Cooperation::ID, Carnivorous::ID, 4),
            new CardDefinition('high_body_weight__fat_tissue', HighBodyWeight::ID, FatTissue::ID, 4),
            new CardDefinition('high_body_weight__carnivorous', HighBodyWeight::ID, Carnivorous::ID, 4),
        ];
    }

    /**
     * @template T
     * @param callable(TraitModule): list<T> $hooks
     * @return list<T>
     */
    private static function collect(callable $hooks): array
    {
        return array_merge(...array_map($hooks, self::traitModules()));
    }
}
