<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

final readonly class FoodBankRolled implements DomainEvent
{
    /** @param list<int> $dice */
    public function __construct(
        public array $dice,
        public int $bonus,
        public int $size,
    ) {
    }

    public function name(): string
    {
        return 'food_bank_rolled';
    }

    public function data(): array
    {
        return ['dice' => $this->dice, 'bonus' => $this->bonus, 'size' => $this->size];
    }
}
