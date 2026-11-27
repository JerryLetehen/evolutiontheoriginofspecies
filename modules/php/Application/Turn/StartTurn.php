<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\TurnStarted;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;

/** NewTurn state: next turn number, rotate the first player, open the development phase. */
final class StartTurn
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
    ) {
    }

    public function run(): void
    {
        $board = $this->boards->load();
        $board->startTurn();
        $board->beginPhase();
        $this->boards->save($board);
        $this->events->publish(new TurnStarted($board->turnNo, $board->firstPlayerId));
    }
}
