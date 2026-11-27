<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

/** The result of rolling for the food bank. */
final readonly class FoodBankRoll
{
    /** @param list<int> $dice */
    public function __construct(
        public array $dice,
        public int $bonus,
    ) {
    }

    public function size(): int
    {
        return array_sum($this->dice) + $this->bonus;
    }
}
