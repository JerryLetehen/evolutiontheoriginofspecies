<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

final readonly class FoodWave
{
    /** @param list<FoodGiven> $given */
    public function __construct(
        public array $given,
        public ?ShareWave $pending = null,
    ) {
    }

    public function first(): ?FoodGiven
    {
        return $this->given[0] ?? null;
    }

    /** @return list<FoodGiven> */
    public function shared(): array
    {
        return array_values(array_filter($this->given, static fn (FoodGiven $g): bool => $g->linkCardId !== null));
    }
}
