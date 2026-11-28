<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

/**
 * In which order defenses run (docs/spec/05-architecture.md, Defense order). Every defense that can be
 * used must be used (owner, 2026-11-28). The `first` ones run first, in list order. The owner then
 * picks the order of the `anyOrder` ones. Changing the order is a data change.
 */
final readonly class DefenseOrder
{
    /**
     * @param list<string> $first    trait ids, fixed order
     * @param list<string> $anyOrder trait ids, the owner picks the order
     */
    public function __construct(
        public array $first,
        public array $anyOrder,
    ) {
    }

    /** @return list<string> */
    public function all(): array
    {
        return [...$this->first, ...$this->anyOrder];
    }
}
