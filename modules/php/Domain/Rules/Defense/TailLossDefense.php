<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\AttachedTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\TailLoss;

/**
 * @see docs/spec/open-questions.md item 13
 * @see docs/spec/open-questions.md item 50
 */
final class TailLossDefense implements DefenseRule
{
    public const REWARD = 1;

    public function traitId(): string
    {
        return TailLoss::ID;
    }

    public function choiceKind(): ChoiceKind
    {
        return ChoiceKind::Trait;
    }

    public function choices(Board $board, PendingAttack $attack): array
    {
        $target = $board->animal($attack->targetId);
        if (!$target->has(TailLoss::ID)) {
            return [];
        }

        return array_map(static fn (AttachedTrait $t): int => $t->cardId, $target->traits());
    }

    public function apply(Board $board, PendingAttack $attack, int $choice): DefenseResult
    {
        $board->animal($attack->targetId)->detach($choice);

        return DefenseResult::traitDropped($choice, self::REWARD);
    }
}
