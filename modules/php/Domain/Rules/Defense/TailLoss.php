<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\AttachedTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Link;

/**
 * Tail Loss: the animal drops one of its trait cards, Tail Loss itself included (open-questions.md,
 * item 13), or one of its pairwise cards, which leaves both animals (item 50). It survives.
 * The attacker gets 1 blue instead of 2.
 */
final class TailLoss implements DefenseRule
{
    public const ID = 'tail_loss';
    public const REWARD = 1;

    public function traitId(): string
    {
        return self::ID;
    }

    public function choiceKind(): ChoiceKind
    {
        return ChoiceKind::Trait;
    }

    public function choices(Board $board, PendingAttack $attack): array
    {
        $target = $board->animal($attack->targetId);
        if (!$target->has(self::ID)) {
            return [];
        }

        return [
            ...array_map(static fn (AttachedTrait $t): int => $t->cardId, $target->traits()),
            ...array_map(static fn (Link $l): int => $l->cardId, $board->linksOf($target->id)),
        ];
    }

    public function apply(Board $board, PendingAttack $attack, int $choice): DefenseResult
    {
        if ($board->hasLink($choice)) {
            $board->removeLink($choice);
        } else {
            $board->animal($attack->targetId)->detach($choice);
        }

        return DefenseResult::traitDropped($choice, self::REWARD);
    }
}
