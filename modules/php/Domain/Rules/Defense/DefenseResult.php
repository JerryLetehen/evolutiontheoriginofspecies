<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

/** The result of one defense. Value object: rules return it, AttackResolver acts on it. */
final readonly class DefenseResult
{
    private function __construct(
        public DefenseOutcome $outcome,
        /** Die roll, 0 if none. */
        public int $roll = 0,
        public ?int $newTargetId = null,
        /** Trait card the animal lost. It goes to the owner's discard pile. */
        public ?int $droppedCardId = null,
        /** Blue tokens for the attacker when the attack ends. */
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
