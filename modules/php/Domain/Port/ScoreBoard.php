<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Port;

/** Final score and tie breaker, as shown on the BGA results screen. */
interface ScoreBoard
{
    public function set(int $playerId, int $score, int $tieBreaker): void;
}
