<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

final readonly class DefenseResult
{
    private function __construct(
        public DefenseOutcome $outcome,
        public int $roll = 0,
        public ?int $newTargetId = null,
        public ?int $droppedCardId = null,
        public int $reward = 0,
    ) {
    }

    public static function escaped(int $roll = 0): self
    {
        return new self(DefenseOutcome::Escaped, roll: $roll);
    }

    public static function failed(int $roll = 0): self
    {
        return new self(DefenseOutcome::Failed, roll: $roll);
    }

    public static function redirected(int $newTargetId): self
    {
        return new self(DefenseOutcome::Redirected, newTargetId: $newTargetId);
    }

    public static function traitDropped(int $cardId, int $reward): self
    {
        return new self(DefenseOutcome::TraitDropped, droppedCardId: $cardId, reward: $reward);
    }
}
