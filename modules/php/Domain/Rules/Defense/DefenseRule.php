<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * A trait that reacts when its animal is attacked (docs/spec/05-architecture.md, Defense order).
 * Whether it is forced or optional, and in which order it runs, comes from DefenseOrder, not from here.
 * A rule changes only its own trait. AttackResolver applies the outcome (new target, reward, end).
 */
interface DefenseRule
{
    /** The trait id on the attacked animal. */
    public function traitId(): string;

    /** What the defender picks: nothing, another animal, or a trait card. */
    public function choiceKind(): ChoiceKind;

    /**
     * Legal choices now. Empty = the defense cannot be used.
     * ChoiceKind::None uses the single choice 0.
     *
     * @return list<int>
     */
    public function choices(Board $board, PendingAttack $attack): array;

    /** Uses the defense. $choice is one of choices(). */
    public function apply(Board $board, PendingAttack $attack, int $choice): DefenseResult;
}
