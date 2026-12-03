<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Port;

interface ScoreBoard
{
    public function set(int $playerId, int $score, int $tieBreaker): void;
}
