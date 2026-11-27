<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\ScoreBoard;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Scoring;

/**
 * Live score: the points each player would have if the game ended now (animals and traits on the
 * table), with the discard pile as tie breaker. Shown in the BGA player panels during the game.
 * The final score at the end uses the same rule (FinalScore).
 */
final class UpdateLiveScore
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly CardZones $cards,
        private readonly ScoreBoard $scoreBoard,
        private readonly Scoring $scoring,
    ) {
    }

    public function run(): void
    {
        foreach ($this->scoring->score($this->boards->load()) as $playerId => $points) {
            $this->scoreBoard->set($playerId, $points, $this->cards->discardCount($playerId));
        }
    }
}
