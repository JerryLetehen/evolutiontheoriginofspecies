<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Grazing: destroy 1 red token in the food bank. A free action. Each Grazing trait once per feeding turn
 * of its owner (open-questions.md, item 30). It may take the last token, even when the player would
 * otherwise have to take food: an empty bank may starve the player's own animals too (item 51).
 */
final class Grazing implements FreeAction
{
    public const ID = 'grazing';

    public function traitId(): string
    {
        return self::ID;
    }

    /** @return list<int> own animal ids that may graze now */
    public function options(Board $board, int $playerId): array
    {
        if ($board->foodBank <= 0) {
            return [];
        }
        $ids = [];
        foreach ($board->animalsOf($playerId) as $animal) {
            $trait = $animal->trait(self::ID);
            if ($trait !== null && !$board->act->used($trait->cardId)) {
                $ids[] = $animal->id;
            }
        }

        return $ids;
    }

    public function available(Board $board, int $playerId): bool
    {
        return $this->options($board, $playerId) !== [];
    }

    /** Returns the Grazing card id. */
    public function apply(Board $board, int $playerId, int $animalId): int
    {
        if (!in_array($animalId, $this->options($board, $playerId), true)) {
            throw new RuleViolation(RuleViolation::ACTION_NOT_ALLOWED);
        }
        $cardId = $board->animal($animalId)->trait(self::ID)->cardId;
        $board->foodBank--;
        $board->act->use($cardId);

        return $cardId;
    }
}
