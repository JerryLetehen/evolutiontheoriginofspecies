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
 * Development phase. Slice 1: play a card as an animal, or pass.
 * A player with no animals must play a card first (open-questions.md, item 38).
 */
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

    /** The hand is private, so the client uses its own hand. mustPlay hides the Pass button. */
    public function getArgs(int $activePlayerId): array
    {
        return [
            'mustPlay' => $this->game->services->passDevelopment->mustPlay($activePlayerId),
        ];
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
        try {
            $this->game->services->passDevelopment->run($activePlayerId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }

        return NextDevelopmentPlayer::class;
    }

    /** A player who left the game plays a card if they must, otherwise passes. */
    function zombie(int $playerId): string
    {
        if ($this->game->services->passDevelopment->mustPlay($playerId)) {
            return $this->actPlayAnimal($this->game->services->cards->hand($playerId)[0], $playerId);
        }

        return $this->actPass($playerId);
    }
}
