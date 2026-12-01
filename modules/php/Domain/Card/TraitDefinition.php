<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

/**
 * Static data of one trait (docs/spec/03-traits.md). Behavior lives in rule classes.
 * foodModifier is also the extra end-of-game points (docs/spec/01-overview.md).
 */
final readonly class TraitDefinition
{
    /** @param list<string> $excludes traits that cannot sit on the same animal */
    public function __construct(
        public string $id,
        public int $foodModifier = 0,
        public Placement $placement = Placement::OwnAnimal,
        public bool $unique = true,
        public array $excludes = [],
        /** While this trait is used this turn, the animal counts as FED (Hibernation Ability). */
        public bool $fedWhenUsed = false,
        /**
         * Pairwise traits only: the link has a direction (animal A to animal B, Symbiosis). Links of
         * this trait may not form a loop, so A -> B -> A or A -> B -> C -> A are not allowed (items 46, 47).
         */
        public bool $directed = false,
    ) {
    }
}
