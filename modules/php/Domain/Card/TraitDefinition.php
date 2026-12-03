<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

/**
 * @see docs/spec/03-traits.md
 * @see docs/spec/01-overview.md
 */
final readonly class TraitDefinition
{
    /** @param list<string> $excludes */
    public function __construct(
        public string $id,
        public int $foodModifier = 0,
        public Placement $placement = Placement::OwnAnimal,
        public bool $unique = true,
        public array $excludes = [],
        public bool $fedWhenUsed = false,
        /** @see docs/spec/open-questions.md items 46, 47 */
        public bool $directed = false,
    ) {
    }
}
