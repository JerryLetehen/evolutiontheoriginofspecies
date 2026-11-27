<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Game;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text\UserMessages;

/**
 * Feeding phase. Slice 1: take one red token for an unfed animal. The take is forced while
 * possible, and a player without a possible move is passed by NextFeedingPlayer.
 */
class Feeding extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: 40,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must feed an animal'),
            descriptionMyTurn: clienttranslate('${you} must choose an animal to feed'),
        );
    }

    public function getArgs(int $activePlayerId): array
    {
        return [
            'animalIds' => $this->game->services->takeFood->options($activePlayerId),
        ];
    }

    #[PossibleAction]
    public function actTakeFood(int $animalId, int $activePlayerId): string
    {
        try {
            $this->game->services->takeFood->run($activePlayerId, $animalId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }
        $this->game->giveExtraTime($activePlayerId);

        return NextFeedingPlayer::class;
    }

    #[PossibleAction]
    public function actPass(int $activePlayerId): string
    {
        try {
            $this->game->services->takeFood->assertMayPass($activePlayerId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }
        $this->game->services->passPlayer->run($activePlayerId, Phase::Feeding);

        return NextFeedingPlayer::class;
    }

    /** A player who left the game feeds their first hungry animal, or passes. */
    function zombie(int $playerId): string
    {
        $options = $this->game->services->takeFood->options($playerId);

        return $options === [] ? $this->actPass($playerId) : $this->actTakeFood($options[0], $playerId);
    }
}
