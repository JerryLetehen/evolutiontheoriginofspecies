<?php

declare(strict_types=1);

namespace Tests\Support;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;

/**
 * Keeps the board in memory. Like the real repository, it hands out a fresh copy on every load,
 * so a test that forgets to save sees the bug.
 */
final class InMemoryBoardRepository implements BoardRepository
{
    private Board $stored;

    public function __construct(Board $board)
    {
        $this->stored = clone $board;
    }

    public function load(): Board
    {
        return clone $this->stored;
    }

    public function save(Board $board): void
    {
        $this->stored = clone $board;
    }
}
