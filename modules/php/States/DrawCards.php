<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\EvolutionTheOriginofSpecies\Game;

/**
 * Deals new cards. Slice 0 stub: nobody draws. The game ends after a fixed number of turns, so a
 * whole game can be played through to the end screen. Slice 1 replaces this with the real rules.
 */
class DrawCards extends GameState
{
    private const SLICE_0_TURNS = 2;

    function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: 60,
            type: StateType::GAME,
        );
    }

    function onEnteringState(): string
    {
        $board = $this->game->services->boards->load();

        return $board->turnNo >= self::SLICE_0_TURNS ? EndScore::class : NewTurn::class;
    }
}
