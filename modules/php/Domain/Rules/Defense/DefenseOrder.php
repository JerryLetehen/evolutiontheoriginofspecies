<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

/** @see docs/spec/05-architecture.md */
final readonly class DefenseOrder
{
    /**
     * @param list<string> $first
     * @param list<string> $anyOrder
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
