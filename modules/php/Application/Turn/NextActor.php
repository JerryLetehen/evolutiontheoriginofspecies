<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;

/** Picks the next player who has not passed in the current phase. */
final class NextActor
{
    public function __construct(
        private readonly BoardRepository $boards,
    ) {
    }

    /** @return int|null the player to activate, or null when everyone has passed */
    public function run(): ?int
    {
        $board = $this->boards->load();
        $next = $board->nextActor();
        $this->boards->save($board);

        return $next;
    }
}
