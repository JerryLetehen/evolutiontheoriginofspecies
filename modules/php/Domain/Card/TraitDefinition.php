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
    ) {
    }
}
