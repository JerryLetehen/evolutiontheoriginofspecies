<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\EvolutionTheOriginofSpecies\Game;

/** Kills unfed and poisoned animals. Slice 0 stub: there are no animals yet. */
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
        return DrawCards::class;
    }
}
