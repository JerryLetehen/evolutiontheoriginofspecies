<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\CardCatalog;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Placement;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Can this trait go on this animal? (docs/spec/02-game-loop.md, placement rules)
 * - Own animals only (Parasite: opponents' animals only).
 * - No two copies of the same trait, except traits marked not unique (Fat Tissue).
 * - Traits that exclude each other (Scavenger and Carnivorous) never share an animal.
 * Pairwise traits (pairProblem): two different own animals, not the same trait twice on one pair,
 * and no loop of a directed trait (Symbiosis, open-questions.md, items 42, 46, 47).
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

    /**
     * Can this pairwise trait join these two animals? For a directed trait, $a is the start (the symbiont).
     *
     * @return string|null a RuleViolation reason, or null if allowed
     */
    public function pairProblem(Board $board, int $playerId, Animal $a, Animal $b, string $traitId): ?string
    {
        $trait = $this->catalog->trait($traitId);
        if ($trait->placement !== Placement::OwnPair
            || $a->id === $b->id
            || $a->ownerId !== $playerId
            || $b->ownerId !== $playerId
        ) {
            return RuleViolation::WRONG_ANIMAL;
        }
        foreach ($board->linksOf($a->id) as $link) {
            if ($link->traitId === $traitId && $link->joins($a->id, $b->id)) {
                return RuleViolation::PAIR_TRAIT_ALREADY_THERE;
            }
        }
        if ($trait->directed && $this->reaches($board, $traitId, $b->id, $a->id)) {
            return RuleViolation::PAIR_LOOP;
        }

        return null;
    }

    /** Is there a path from $from to $to along links of this trait, following their direction? */
    private function reaches(Board $board, string $traitId, int $from, int $to): bool
    {
        $seen = [];
        $todo = [$from];
        while ($todo !== []) {
            $id = array_pop($todo);
            if ($id === $to) {
                return true;
            }
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            foreach ($board->linksOf($id) as $link) {
                if ($link->traitId === $traitId && $link->animalA === $id) {
                    $todo[] = $link->animalB;
                }
            }
        }

        return false;
    }
}
