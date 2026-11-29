<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Game;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text\UserMessages;

/**
 * The feeding player picks which animal gets a red token through Communication, because the food bank
 * has fewer tokens than links that want one (open-questions.md, item 48). Same active player as Feeding.
 */
class ShareFood extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: 43,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must choose which animal gets the red token'),
            descriptionMyTurn: clienttranslate('${you} must choose which animal gets the red token (Communication)'),
        );
    }

    public function getArgs(): array
    {
        return $this->game->services->shareFood->options();
    }

    #[PossibleAction]
    public function actShareFood(int $animalId, int $activePlayerId): string
    {
        try {
            $again = $this->game->services->shareFood->run($activePlayerId, $animalId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }

        return $again ? ShareFood::class : NextFeedingPlayer::class;
    }

    /** A player who left picks the first animal. */
    function zombie(int $playerId): string
    {
        return $this->game->services->shareFood->zombie($playerId) ? ShareFood::class : NextFeedingPlayer::class;
    }
}
