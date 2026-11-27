<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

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
    public const ENABLED_TRAITS = ['carnivorous', 'poisonous', 'scavenger', 'fat_tissue'];

    public static function catalog(): CardCatalog
    {
        return new CardCatalog(self::cards(), self::traits(), self::ENABLED_TRAITS);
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
            new TraitDefinition('hibernation_ability'),
            new TraitDefinition('parasite', foodModifier: 2, placement: Placement::OpponentAnimal),
            new TraitDefinition('communication', placement: Placement::OwnPair, unique: false),
            new TraitDefinition('cooperation', placement: Placement::OwnPair, unique: false),
            new TraitDefinition('symbiosis', placement: Placement::OwnPair, unique: false),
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
