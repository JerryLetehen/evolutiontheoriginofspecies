<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Board;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\FatTissue;
use InvalidArgumentException;

/** @see docs/spec/open-questions.md item 28 */
final class Animal
{
    public const BASE_FOOD_NEED = 1;

    /** @var list<AttachedTrait> */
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
        return $this->food() >= $this->foodNeed() || $this->fedByTrait();
    }

    public function fedByTrait(): bool
    {
        foreach ($this->traits as $trait) {
            if ($trait->fedWhenUsed && $trait->used) {
                return true;
            }
        }

        return false;
    }

    public function addRed(): void
    {
        $this->red++;
    }

    public function addBlue(): void
    {
        $this->blue++;
    }

    public function missingFood(): int
    {
        return $this->isFed() ? 0 : $this->foodNeed() - $this->food();
    }

    public function loseToken(): bool
    {
        if ($this->red > 0) {
            $this->red--;

            return true;
        }
        if ($this->blue > 0) {
            $this->blue--;

            return false;
        }
        throw new InvalidArgumentException("Animal {$this->id} has no token to lose");
    }

    public function fatTokens(): int
    {
        return count(array_filter($this->traits, static fn (AttachedTrait $t): bool => $t->traitId === FatTissue::ID && $t->fat));
    }

    public function freeFatSlots(): int
    {
        return count(array_filter($this->traits, static fn (AttachedTrait $t): bool => $t->traitId === FatTissue::ID && !$t->fat));
    }

    public function canReceive(): bool
    {
        return !$this->isFed() || $this->freeFatSlots() > 0;
    }

    public function receive(bool $red): string
    {
        if (!$this->isFed()) {
            $red ? $this->red++ : $this->blue++;

            return 'food';
        }
        foreach ($this->traits as $trait) {
            if ($trait->traitId === FatTissue::ID && !$trait->fat) {
                $trait->fat = true;

                return 'fat';
            }
        }

        return 'lost';
    }

    public function useFat(int $count): void
    {
        if ($count < 1 || $count > $this->fatTokens()) {
            throw new InvalidArgumentException("Animal {$this->id} cannot use $count fat");
        }
        for ($i = count($this->traits) - 1; $i >= 0 && $count > 0; $i--) {
            $trait = $this->traits[$i];
            if ($trait->traitId === FatTissue::ID && $trait->fat) {
                $trait->fat = false;
                $this->blue++;
                $count--;
            }
        }
    }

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

    public function detach(int $cardId): AttachedTrait
    {
        foreach ($this->traits as $i => $trait) {
            if ($trait->cardId === $cardId) {
                array_splice($this->traits, $i, 1);

                return $trait;
            }
        }
        throw new InvalidArgumentException("Card $cardId is not on animal {$this->id}");
    }

    /** @return list<int> */
    public function cardIds(): array
    {
        return [$this->id, ...array_map(static fn (AttachedTrait $t): int => $t->cardId, $this->traits)];
    }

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
