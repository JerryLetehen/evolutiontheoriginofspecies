<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Game;

/** Activates the next player who has not passed, or ends the feeding phase. */
class NextFeedingPlayer extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: 41,
            type: StateType::GAME,
        );
    }

    function onEnteringState(): string
    {
        $next = $this->game->services->nextActor->run(Phase::Feeding);
        if ($next === null) {
            return Extinction::class;
        }

        $this->game->gamestate->changeActivePlayer($next);

        return Feeding::class;
    }
}
