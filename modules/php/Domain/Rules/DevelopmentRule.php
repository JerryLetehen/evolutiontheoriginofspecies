<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * Development phase limits.
 * Owner decision (open-questions.md, item 38): a player with no animals and at least one card
 * in hand must play a card before they may pass. The printed rules allow passing at any time.
 */
final class DevelopmentRule
{
    public function mustPlay(Board $board, int $playerId, int $handCount): bool
    {
        return $handCount > 0 && $board->animalsOf($playerId) === [];
    }
}
