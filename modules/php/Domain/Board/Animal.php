<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Board;

use InvalidArgumentException;

/**
 * An animal on the table. Its id is the id of the card played (back side up) as the animal.
 * Food need = 1 + the food modifiers of its traits (Carnivorous +1, later High Body Weight +1, Parasite +2).
 */
final class Animal
{
    public const BASE_FOOD_NEED = 1;

    /** @var list<AttachedTrait> in the order they were played */
    private array $traits = [];

    /** @param list<AttachedTrait> $traits */
    public function __construct(
        public readonly int $id,
        public readonly int $ownerId,
        private int $position,
        private int $red = 0,
        private int $blue = 0,
        array $traits = [],
    ) {
        foreach ($traits as $trait) {
            $this->attach($trait);
        }
    }

    /** Place in the owner's row, 1 = leftmost. Changes when an animal is put in between. */
    public function position(): int
    {
        return $this->position;
    }

    public function moveTo(int $position): void
    {
        $this->position = $position;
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
        $need = self::BASE_FOOD_NEED;
        foreach ($this->traits as $trait) {
            $need += $trait->foodModifier;
        }

        return $need;
    }

    public function isFed(): bool
    {
        return $this->food() >= $this->foodNeed();
    }

    public function addRed(): void
    {
        $this->red++;
    }

    public function addBlue(): void
    {
        $this->blue++;
    }

    /** Draw phase: all food tokens are removed. */
    public function clearFood(): void
    {
        $this->red = 0;
        $this->blue = 0;
    }

    /** @return list<AttachedTrait> */
    public function traits(): array
    {
        return $this->traits;
    }

    public function has(string $traitId): bool
    {
        return $this->trait($traitId) !== null;
    }

    public function trait(string $traitId): ?AttachedTrait
    {
        foreach ($this->traits as $trait) {
            if ($trait->traitId === $traitId) {
                return $trait;
            }
        }

        return null;
    }

    public function attach(AttachedTrait $trait): void
    {
        foreach ($this->traits as $existing) {
            if ($existing->cardId === $trait->cardId) {
                throw new InvalidArgumentException("Card {$trait->cardId} is already on animal {$this->id}");
            }
        }
        $this->traits[] = $trait;
    }

    /** @return list<int> the animal card and all its trait cards */
    public function cardIds(): array
    {
        return [$this->id, ...array_map(static fn (AttachedTrait $t): int => $t->cardId, $this->traits)];
    }

    /** Draw phase: used traits (turned sideways) are turned back. */
    public function resetUsedTraits(): void
    {
        foreach ($this->traits as $trait) {
            $trait->used = false;
        }
    }

    public function __clone()
    {
        foreach ($this->traits as $i => $trait) {
            $this->traits[$i] = clone $trait;
        }
    }
}
