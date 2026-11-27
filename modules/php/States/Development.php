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

/** Development phase. Slice 1: play a card as an animal, or pass. */
class Development extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: 20,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} may play a card or pass'),
            descriptionMyTurn: clienttranslate('${you} may play a card or pass'),
        );
    }

    /** The hand is private, so the client uses its own hand. Nothing public to add here. */
    public function getArgs(): array
    {
        return [];
    }

    #[PossibleAction]
    public function actPlayAnimal(int $cardId, int $activePlayerId): string
    {
        try {
            $this->game->services->playAnimal->run($activePlayerId, $cardId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }
        $this->game->giveExtraTime($activePlayerId);

        return NextDevelopmentPlayer::class;
    }

    #[PossibleAction]
    public function actPass(int $activePlayerId): string
    {
        $this->game->services->passPlayer->run($activePlayerId, Phase::Development);

        return NextDevelopmentPlayer::class;
    }

    /** A player who left the game passes. */
    function zombie(int $playerId): string
    {
        return $this->actPass($playerId);
    }
}
