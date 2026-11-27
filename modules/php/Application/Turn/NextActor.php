<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\PlayerPassed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;

/**
 * Picks the next player who has not passed in the current phase. A player with no possible
 * move is passed by the game (open-questions.md, item 34), so nobody waits for a click.
 * Leaving the feeding phase this way also lets hungry animals eat their fat (item 33).
 */
final class NextActor
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly ActionAvailability $availability,
        private readonly LeaveFeeding $leaveFeeding,
    ) {
    }

    /** @return int|null the player to activate, or null when everyone has passed */
    public function run(Phase $phase): ?int
    {
        $board = $this->boards->load();
        $events = [];
        $next = null;
        while (($candidate = $board->nextActor()) !== null) {
            if ($this->availability->canAct($board, $candidate, $phase)) {
                $next = $candidate;
                break;
            }
            if ($phase === Phase::Feeding) {
                array_push($events, ...$this->leaveFeeding->apply($board, $candidate));
            }
            $board->pass($candidate);
            $events[] = new PlayerPassed($candidate, $phase, auto: true);
        }
        $this->boards->save($board);

        foreach ($events as $event) {
            $this->events->publish($event);
        }

        return $next;
    }
}
