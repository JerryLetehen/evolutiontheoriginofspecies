<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

/**
 * Which defenses are forced and in which order (docs/spec/05-architecture.md, Defense order).
 * Forced ones run first, in list order, with no option to skip. The owner then picks among the
 * optional ones in any order, or uses none. Changing the order is a data change.
 */
final readonly class DefenseOrder
{
    /**
     * @param list<string> $forced   trait ids
     * @param list<string> $optional trait ids
     */
    public function __construct(
        public array $forced,
        public array $optional,
    ) {
    }

    /** @return list<string> */
    public function all(): array
    {
        return [...$this->forced, ...$this->optional];
    }
}
