<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\PlayerScored;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\ScoreBoard;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Scoring;

/** End of game: count points. Tie breaker: more cards in your own discard pile. */
final class FinalScore
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly CardZones $cards,
        private readonly EventBus $events,
        private readonly ScoreBoard $scoreBoard,
        private readonly Scoring $scoring,
    ) {
    }

    public function run(): void
    {
        $board = $this->boards->load();
        foreach ($this->scoring->score($board) as $playerId => $points) {
            $discards = $this->cards->discardCount($playerId);
            $this->scoreBoard->set($playerId, $points, $discards);
            $this->events->publish(new PlayerScored($playerId, $points, $discards));
        }
    }
}
