<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\DomainEvent;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FatUsed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FatRule;

/**
 * What happens when a player leaves the feeding phase (Pass, or passed by the game):
 * hungry animals with enough fat eat it (open-questions.md, item 33).
 * Works on a loaded board; the caller saves it and publishes the events.
 */
final class LeaveFeeding
{
    public function __construct(
        private readonly FatRule $fat,
    ) {
    }

    /** @return list<DomainEvent> */
    public function apply(Board $board, int $playerId): array
    {
        $events = [];
        foreach ($this->fat->autoConvert($board, $playerId) as $animalId => $count) {
            $events[] = new FatUsed($playerId, $animalId, $count, auto: true);
        }

        return $events;
    }
}
