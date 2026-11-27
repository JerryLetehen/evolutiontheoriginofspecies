<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\EvolutionTheOriginofSpecies\Game;

/** Start of a turn: number, first player, open the development phase. */
class NewTurn extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: 10,
            type: StateType::GAME,
            updateGameProgression: true,
        );
    }

    function onEnteringState(): string
    {
        $this->game->services->startTurn->run();
        $this->bga->tableStats->inc('turns_played', 1);

        return NextDevelopmentPlayer::class;
    }
}
