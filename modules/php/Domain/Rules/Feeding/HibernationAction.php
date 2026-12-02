<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\HibernationAbility;

/**
 * Hibernation Ability: the animal counts as FED for this turn (the trait data says fedWhenUsed).
 * A free action. Not two turns in a row, not in the last turn of the game (docs/spec/03-traits.md).
 * Only for an animal that is not FED yet: on a FED animal it would do nothing.
 */
final class HibernationAction implements FreeAction
{
    public function traitId(): string
    {
        return HibernationAbility::ID;
    }

    /** @return list<int> own animal ids that may hibernate now */
    public function options(Board $board, int $playerId): array
    {
        if ($board->lastTurn) {
            return [];
        }
        $ids = [];
        foreach ($board->animalsOf($playerId) as $animal) {
            $trait = $animal->trait(HibernationAbility::ID);
            if ($trait !== null
                && !$trait->used
                && !$animal->isFed()
                && $trait->lastUsedTurn !== $board->turnNo - 1
            ) {
                $ids[] = $animal->id;
            }
        }

        return $ids;
    }

    public function available(Board $board, int $playerId): bool
    {
        return $this->options($board, $playerId) !== [];
    }

    /** Returns the Hibernation card id. */
    public function apply(Board $board, int $playerId, int $animalId): int
    {
        if (!in_array($animalId, $this->options($board, $playerId), true)) {
            throw new RuleViolation(RuleViolation::ACTION_NOT_ALLOWED);
        }
        $trait = $board->animal($animalId)->trait(HibernationAbility::ID);
        $trait->used = true;
        $trait->lastUsedTurn = $board->turnNo;

        return $trait->cardId;
    }
}
