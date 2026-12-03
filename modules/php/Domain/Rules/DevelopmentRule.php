<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/** @see docs/spec/open-questions.md item 38 */
final class DevelopmentRule
{
    public function mustPlay(Board $board, int $playerId, int $handCount): bool
    {
        return $handCount > 0 && $board->animalsOf($playerId) === [];
    }
}
