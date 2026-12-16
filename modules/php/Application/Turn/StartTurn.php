<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\TurnStarted;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;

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
        $this->events->publish(new TurnStarted($board->turnNo, $board->firstPlayerId, $this->restingCardIds($board)));
    }

    /** @return list<int> */
    private function restingCardIds(Board $board): array
    {
        $ids = [];
        foreach ($board->animals() as $animal) {
            foreach ($animal->traits() as $trait) {
                if ($trait->isResting($board->turnNo)) {
                    $ids[] = $trait->cardId;
                }
            }
        }

        return $ids;
    }
}
