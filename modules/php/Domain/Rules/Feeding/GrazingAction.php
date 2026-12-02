<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Grazing;

/**
 * Grazing: destroy 1 red token in the food bank. A free action. Each Grazing trait once per feeding turn
 * of its owner (open-questions.md, item 30). It may take the last token, even when the player would
 * otherwise have to take food: an empty bank may starve the player's own animals too (item 51).
 */
final class GrazingAction implements FreeAction
{
    public function traitId(): string
    {
        return Grazing::ID;
    }

    /** @return list<int> own animal ids that may graze now */
    public function options(Board $board, int $playerId): array
    {
        if ($board->foodBank <= 0 || !$this->matters($board, $playerId)) {
            return [];
        }
        $ids = [];
        foreach ($board->animalsOf($playerId) as $animal) {
            $trait = $animal->trait(Grazing::ID);
            if ($trait !== null && !$board->act->used($trait->cardId)) {
                $ids[] = $animal->id;
            }
        }

        return $ids;
    }

    /**
     * Destroying a token only matters if someone could still eat it: another player who has not passed,
     * or one of the player's own hungry animals (item 51). If everyone else passed and all own animals are
     * FED, the leftover tokens are thrown away at the end of feeding anyway (item 53).
     */
    private function matters(Board $board, int $playerId): bool
    {
        foreach ($board->players() as $other) {
            if ($other !== $playerId && !$board->hasPassed($other)) {
                return true;
            }
        }
        foreach ($board->animalsOf($playerId) as $animal) {
            if (!$animal->isFed()) {
                return true;
            }
        }

        return false;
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
        $cardId = $board->animal($animalId)->trait(Grazing::ID)->cardId;
        $board->foodBank--;
        $board->act->use($cardId);

        return $cardId;
    }
}
