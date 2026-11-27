<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\Games\EvolutionTheOriginofSpecies\Game;

const ST_END_GAME = 99;

/** Counts the final points, then ends the game. */
class EndScore extends \Bga\GameFramework\States\GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: 98,
            type: StateType::GAME,
        );
    }

    public function onEnteringState()
    {
        $this->game->services->finalScore->run();

        return ST_END_GAME;
    }
}
