<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga;

use Bga\GameFramework\Components\Counters\PlayerCounter;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\ScoreBoard;

final class BgaScoreBoard implements ScoreBoard
{
    public function __construct(
        private readonly PlayerCounter $score,
        private readonly PlayerCounter $scoreAux,
    ) {
    }

    public function set(int $playerId, int $score, int $tieBreaker): void
    {
        if ($this->score->get($playerId) !== $score) {
            $this->score->set($playerId, $score);
        }
        if ($this->scoreAux->get($playerId) !== $tieBreaker) {
            $this->scoreAux->set($playerId, $tieBreaker);
        }
    }
}
