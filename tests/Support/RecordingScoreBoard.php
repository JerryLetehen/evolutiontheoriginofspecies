<?php

declare(strict_types=1);

namespace Tests\Support;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\ScoreBoard;

final class RecordingScoreBoard implements ScoreBoard
{
    /** @var array<int, array{int, int}> player id => [score, tie breaker] */
    public array $scores = [];

    public function set(int $playerId, int $score, int $tieBreaker): void
    {
        $this->scores[$playerId] = [$score, $tieBreaker];
    }
}
