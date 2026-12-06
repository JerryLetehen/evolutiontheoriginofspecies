<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\PlayerPassed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\TraitsRecovered;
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

    /**
     * The next player who has a move, or null when the phase is over.
     * The feeding phase is over when every player has passed, or when every player still in it
     * skipped in a row (item 56). Then fat is converted for every player (item 33).
     *
     * @return int|null
     */
    public function run(Phase $phase): ?int
    {
        $board = $this->boards->load();
        if ($phase === Phase::Feeding && $this->availability->mayContinue($board, $board->cursor)) {
            return $board->cursor;
        }
        $events = [];
        if ($phase === Phase::Feeding && $board->act->usedCards !== []) {
            $events[] = new TraitsRecovered($board->cursor, $board->act->usedCards);
        }
        $next = null;
        while (!$this->skipRoundOver($board, $phase) && ($candidate = $board->nextActor()) !== null) {
            if ($this->availability->canAct($board, $candidate, $phase)) {
                $next = $candidate;
                break;
            }
            $board->pass($candidate);
            $events[] = new PlayerPassed($candidate, $phase, auto: true);
        }
        if ($next === null && $phase === Phase::Feeding) {
            foreach ($board->playersFromFirst() as $playerId) {
                array_push($events, ...$this->leaveFeeding->apply($board, $playerId));
            }
        }
        $this->boards->save($board);

        foreach ($events as $event) {
            $this->events->publish($event);
        }

        return $next;
    }

    private function skipRoundOver(Board $board, Phase $phase): bool
    {
        if ($phase !== Phase::Feeding || $board->act->skips === 0) {
            return false;
        }

        return $board->act->skips >= $board->playerCount() - count($board->passedPlayers());
    }
}
