<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\PlayerPassed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;

/**
 * @see docs/spec/open-questions.md item 34
 * @see docs/spec/open-questions.md item 33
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

    /** @return int|null */
    public function run(Phase $phase): ?int
    {
        $board = $this->boards->load();
        if ($phase === Phase::Feeding && $this->availability->mayContinue($board, $board->cursor)) {
            return $board->cursor;
        }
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
