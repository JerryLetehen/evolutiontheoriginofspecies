<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga;

use Bga\GameFramework\Components\Counters\PlayerCounter;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\ScoreBoard;

/** Writes the final score and the tie breaker (player_score_aux). The counters notify the client. */
final class BgaScoreBoard implements ScoreBoard
{
    public function __construct(
        private readonly PlayerCounter $score,
        private readonly PlayerCounter $scoreAux,
    ) {
    }

    public function set(int $playerId, int $score, int $tieBreaker): void
    {
        $this->score->set($playerId, $score);
        $this->scoreAux->set($playerId, $tieBreaker);
    }
}
