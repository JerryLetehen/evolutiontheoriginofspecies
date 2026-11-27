<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Board;

/**
 * An animal on the table. Its id is the id of the card played (back side up) as the animal.
 * Slice 1: no traits yet, so every animal needs exactly 1 food.
 */
final class Animal
{
    public const BASE_FOOD_NEED = 1;

    public function __construct(
        public readonly int $id,
        public readonly int $ownerId,
        public readonly int $position,
        private int $red = 0,
        private int $blue = 0,
    ) {
    }

    public function red(): int
    {
        return $this->red;
    }

    public function blue(): int
    {
        return $this->blue;
    }

    /** Red and blue tokens both feed the animal. */
    public function food(): int
    {
        return $this->red + $this->blue;
    }

    public function foodNeed(): int
    {
        return self::BASE_FOOD_NEED;
    }

    public function isFed(): bool
    {
        return $this->food() >= $this->foodNeed();
    }

    public function addRed(): void
    {
        $this->red++;
    }

    /** Draw phase: all food tokens are removed. */
    public function clearFood(): void
    {
        $this->red = 0;
        $this->blue = 0;
    }
}
