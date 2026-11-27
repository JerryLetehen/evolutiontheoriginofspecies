<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\EvolutionTheOriginofSpecies\Game;

/** Deals new cards, clears food tokens, and marks the last turn when the deck runs out. */
class DrawCards extends GameState
{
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
        $this->game->services->dealCards->run();

        return NewTurn::class;
    }
}
