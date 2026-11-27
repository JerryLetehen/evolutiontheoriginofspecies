<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\EvolutionTheOriginofSpecies\Game;

/** Unfed animals die. In the last turn the game goes straight to scoring (no draw phase). */
class Extinction extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: 50,
            type: StateType::GAME,
        );
    }

    function onEnteringState(): string
    {
        $lastTurn = $this->game->services->runExtinction->run();

        return $lastTurn ? EndScore::class : DrawCards::class;
    }
}
