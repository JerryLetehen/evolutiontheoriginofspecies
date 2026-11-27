<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Game;

/** Feeding phase: take food, use a trait, or pass. Slice 0 only has pass. */
class Feeding extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: 40,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} may pass'),
            descriptionMyTurn: clienttranslate('${you} may pass'),
        );
    }

    public function getArgs(): array
    {
        return [];
    }

    #[PossibleAction]
    public function actPass(int $activePlayerId): string
    {
        $this->game->services->passPlayer->run($activePlayerId, Phase::Feeding);
        $this->game->giveExtraTime($activePlayerId);

        return NextFeedingPlayer::class;
    }

    /** A player who left the game passes. */
    function zombie(int $playerId): string
    {
        return $this->actPass($playerId);
    }
}
