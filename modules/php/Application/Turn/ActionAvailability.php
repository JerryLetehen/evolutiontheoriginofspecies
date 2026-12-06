<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;

final class ActionAvailability
{
    public function __construct(
        private readonly CardZones $cards,
        private readonly FeedingOptions $feeding,
    ) {
    }

    public function canAct(Board $board, int $playerId, Phase $phase): bool
    {
        return match ($phase) {
            Phase::Development => $this->cards->handCount($playerId) > 0,
            Phase::Feeding => $this->feeding->hasAnyAction($board, $playerId),
        };
    }

    /** The player closed the turn but may still use Grazing, and has not pressed End turn. */
    public function mayContinue(Board $board, int $playerId): bool
    {
        return $this->feeding->mayContinue($board, $playerId);
    }
}
