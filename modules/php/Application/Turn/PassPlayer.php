<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\PlayerPassed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;

final class PassPlayer
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
    ) {
    }

    public function run(int $playerId, Phase $phase): void
    {
        $board = $this->boards->load();
        $board->pass($playerId);
        $this->boards->save($board);
        $this->events->publish(new PlayerPassed($playerId, $phase));
    }
}
