<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Port;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

interface BoardRepository
{
    public function load(): Board;

    public function save(Board $board): void;
}
