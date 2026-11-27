<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\AttackRule;

/**
 * Mimicry: the owner must send the attack to another of their animals that the attacker may attack.
 * Once per turn per animal, and used up only when it redirects. No legal animal: it does nothing.
 * Two Mimicry animals may send the attack back once, never in a loop (open-questions.md, items 29, 32).
 */
final class Mimicry implements DefenseRule
{
    public const ID = 'mimicry';

    public function __construct(
        private readonly AttackRule $attackRule,
    ) {
    }

    public function traitId(): string
    {
        return self::ID;
    }

    public function choiceKind(): ChoiceKind
    {
        return ChoiceKind::Animal;
    }

    public function choices(Board $board, PendingAttack $attack): array
    {
        $target = $board->animal($attack->targetId);
        $mimicry = $target->trait(self::ID);
        if ($mimicry === null || $mimicry->used) {
            return [];
        }
        $attacker = $board->animal($attack->attackerId);
        $ids = [];
        foreach ($board->animalsOf($target->ownerId) as $animal) {
            if ($animal->id !== $target->id
                && $animal->id !== $attacker->id
                && $this->attackRule->targetAllowed($board, $attacker, $animal)
            ) {
                $ids[] = $animal->id;
            }
        }

        return $ids;
    }

    public function apply(Board $board, PendingAttack $attack, int $choice): DefenseResult
    {
        $board->animal($attack->targetId)->trait(self::ID)->used = true;

        return DefenseResult::redirected($choice);
    }
}
