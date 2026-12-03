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
 * @see docs/spec/03-traits.md
 * @see docs/spec/07-cards.md
 */
final class BaseGame
{
    /** @see docs/spec/12-implementation-plan.md */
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
     * @see docs/spec/open-questions.md item 48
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

    /** @return list<TargetRule> */
    public static function targetRules(): array
    {
        return self::collect(static fn (TraitModule $m): array => $m->targetRules());
    }

    /** @return list<FoodGateRule> */
    public static function foodGateRules(): array
    {
        return self::collect(static fn (TraitModule $m): array => $m->foodGateRules());
    }

    /**
     * @see docs/spec/open-questions.md item 48
     * @return list<FoodShareRule>
     */
    public static function foodShareRules(): array
    {
        return self::collect(static fn (TraitModule $m): array => $m->foodShareRules());
    }

    /**
     * @see docs/spec/open-questions.md item 35
     * @return list<FreeAction>
     */
    public static function freeActions(FoodGate $gate = new FoodGate()): array
    {
        return self::collect(static fn (TraitModule $m): array => $m->freeActions($gate));
    }

    /** @return list<DefenseRule> */
    public static function defenseRules(AttackRule $attackRule, Dice $dice): array
    {
        return self::collect(static fn (TraitModule $m): array => $m->defenseRules($attackRule, $dice));
    }

    /** @see docs/spec/open-questions.md items 14, 29, 32 */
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

    /** @return list<CardDefinition> */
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
