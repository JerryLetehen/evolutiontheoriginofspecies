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
 * Feeding phase: take one red token for an unfed animal, or attack with a Carnivorous.
 * Taking food is forced while possible, but an attack may replace it (open-questions.md, item 40).
 * A player without a possible move is passed by NextFeedingPlayer.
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
            description: clienttranslate('${actplayer} must feed an animal or attack'),
            descriptionMyTurn: clienttranslate('${you} must feed an animal or attack'),
        );
    }

    public function getArgs(int $activePlayerId): array
    {
        $food = $this->game->services->takeFood->options($activePlayerId);

        return [
            'animalIds' => $food,
            'attacks' => (object) $this->game->services->attack->options($activePlayerId),
            'canPass' => $food === [],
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
    public function actAttack(int $attackerId, int $targetId, int $activePlayerId): string
    {
        try {
            $this->game->services->attack->run($activePlayerId, $attackerId, $targetId);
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

    /** A player who left the game feeds their first hungry animal, or passes. It never attacks. */
    function zombie(int $playerId): string
    {
        $options = $this->game->services->takeFood->options($playerId);

        return $options === [] ? $this->actPass($playerId) : $this->actTakeFood($options[0], $playerId);
    }
}
