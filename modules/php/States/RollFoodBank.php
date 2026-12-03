<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\EvolutionTheOriginofSpecies\Game;

class RollFoodBank extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: 30,
            type: StateType::GAME,
        );
    }

    function onEnteringState(): string
    {
        $this->game->services->rollFoodBank->run();

        return NextFeedingPlayer::class;
    }
}
