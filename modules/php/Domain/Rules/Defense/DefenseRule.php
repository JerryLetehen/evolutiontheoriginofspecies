<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/** @see docs/spec/05-architecture.md */
interface DefenseRule
{
    public function traitId(): string;

    public function choiceKind(): ChoiceKind;

    /** @return list<int> */
    public function choices(Board $board, PendingAttack $attack): array;

    public function apply(Board $board, PendingAttack $attack, int $choice): DefenseResult;
}
