<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Grazing;

/**
 * @see docs/spec/open-questions.md item 30
 * @see docs/spec/open-questions.md item 51
 */
final class GrazingAction implements FreeAction
{
    public function traitId(): string
    {
        return Grazing::ID;
    }

    /** @return list<int> */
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
     * @see docs/spec/open-questions.md item 51
     * @see docs/spec/open-questions.md item 53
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
