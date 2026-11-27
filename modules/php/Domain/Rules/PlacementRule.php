<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\CardCatalog;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Placement;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Can this trait go on this animal? (docs/spec/02-game-loop.md, placement rules)
 * - Own animals only (Parasite: opponents' animals only).
 * - No two copies of the same trait, except traits marked not unique (Fat Tissue).
 * - Traits that exclude each other (Scavenger and Carnivorous) never share an animal.
 * Pairwise traits come in slice 6.
 */
final class PlacementRule
{
    public function __construct(
        private readonly CardCatalog $catalog,
    ) {
    }

    /** @return string|null a RuleViolation reason, or null if the trait may be played here */
    public function problem(int $playerId, Animal $animal, string $traitId): ?string
    {
        $trait = $this->catalog->trait($traitId);

        $ownAnimal = $animal->ownerId === $playerId;
        $placeOk = match ($trait->placement) {
            Placement::OwnAnimal => $ownAnimal,
            Placement::OpponentAnimal => !$ownAnimal,
            Placement::OwnPair => false,
        };
        if (!$placeOk) {
            return RuleViolation::WRONG_ANIMAL;
        }
        if ($trait->unique && $animal->has($traitId)) {
            return RuleViolation::TRAIT_ALREADY_THERE;
        }
        foreach ($animal->traits() as $existing) {
            $existingDef = $this->catalog->trait($existing->traitId);
            if (in_array($existing->traitId, $trait->excludes, true) || in_array($traitId, $existingDef->excludes, true)) {
                return RuleViolation::TRAITS_EXCLUDE_EACH_OTHER;
            }
        }

        return null;
    }
}
