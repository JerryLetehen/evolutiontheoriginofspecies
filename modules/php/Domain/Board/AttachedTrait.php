<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Board;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;

final class AttachedTrait
{
    public function __construct(
        public readonly int $cardId,
        public readonly string $cardType,
        public readonly string $traitId,
        public readonly Face $face,
        public readonly int $foodModifier = 0,
        public bool $used = false,
        public bool $fat = false,
        public ?int $lastUsedTurn = null,
        public readonly bool $fedWhenUsed = false,
    ) {
    }

    /** Used in the turn before $turnNo and not allowed again now (Hibernation). Only for display: it does not feed the animal. */
    public function isResting(int $turnNo): bool
    {
        return $this->lastUsedTurn !== null && $this->lastUsedTurn === $turnNo - 1;
    }
}
