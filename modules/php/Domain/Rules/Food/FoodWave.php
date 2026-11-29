<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

/** The result of giving one token: every token that moved, and a pick the owner still has to make. */
final readonly class FoodWave
{
    /** @param list<FoodGiven> $given the first token first, then the shared ones in order */
    public function __construct(
        public array $given,
        public ?ShareWave $pending = null,
    ) {
    }

    public function first(): ?FoodGiven
    {
        return $this->given[0] ?? null;
    }

    /** @return list<FoodGiven> tokens passed on by pairwise traits */
    public function shared(): array
    {
        return array_values(array_filter($this->given, static fn (FoodGiven $g): bool => $g->linkCardId !== null));
    }
}
