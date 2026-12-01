<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\ZombieMove;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Game;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text\UserMessages;

/**
 * Feeding phase: take one red token, attack with a Carnivorous, or use fat. All three end the turn.
 * Grazing, Piracy and Hibernation are free: the turn goes on (item 35).
 * Taking food is forced while an unfed animal can take it, but an attack or using fat may replace it
 * (open-questions.md, item 40). Passing lets hungry animals eat their fat (item 33).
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
        $services = $this->game->services;
        $free = $services->freeActions->options($activePlayerId);

        return [
            'animalIds' => $services->takeFood->options($activePlayerId),
            'attacks' => (object) $services->attack->options($activePlayerId),
            'fat' => (object) $services->useFat->options($activePlayerId),
            'canPass' => $services->passFeeding->mayPass($activePlayerId),
            'grazing' => $free['grazing'],
            'piracy' => (object) $free['piracy'],
            'hibernation' => $free['hibernation'],
        ];
    }

    #[PossibleAction]
    public function actTakeFood(int $animalId, int $activePlayerId): string
    {
        try {
            $mustPick = $this->game->services->takeFood->run($activePlayerId, $animalId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }
        $this->game->giveExtraTime($activePlayerId);

        // Communication wants more red tokens than the bank has: the same player picks who gets them.
        return $mustPick ? ShareFood::class : NextFeedingPlayer::class;
    }

    #[PossibleAction]
    public function actAttack(int $attackerId, int $targetId, int $activePlayerId): string
    {
        try {
            $defenderId = $this->game->services->attack->run($activePlayerId, $attackerId, $targetId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }
        $this->game->giveExtraTime($activePlayerId);
        if ($defenderId !== null) {
            // The defender must choose. The cursor stays on the attacker, so the feeding order goes on after.
            $this->game->gamestate->changeActivePlayer($defenderId);

            return AttackResponse::class;
        }

        return NextFeedingPlayer::class;
    }

    #[PossibleAction]
    public function actUseFat(int $animalId, int $count, int $activePlayerId): string
    {
        try {
            $this->game->services->useFat->run($activePlayerId, $animalId, $count);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }
        $this->game->giveExtraTime($activePlayerId);

        return NextFeedingPlayer::class;
    }

    /** Free action: Grazing destroys a red token in the food bank. */
    #[PossibleAction]
    public function actGraze(int $animalId, int $activePlayerId): string
    {
        try {
            $step = $this->game->services->freeActions->graze($activePlayerId, $animalId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }

        return ShareFood::next($step);
    }

    /** Free action: Piracy takes a token from the victim and gives the pirate 1 blue. */
    #[PossibleAction]
    public function actPirate(int $pirateId, int $victimId, int $activePlayerId): string
    {
        try {
            $step = $this->game->services->freeActions->pirate($activePlayerId, $pirateId, $victimId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }

        return ShareFood::next($step);
    }

    /** Free action: Hibernation Ability makes the animal FED for this turn. */
    #[PossibleAction]
    public function actHibernate(int $animalId, int $activePlayerId): string
    {
        try {
            $step = $this->game->services->freeActions->hibernate($activePlayerId, $animalId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }

        return ShareFood::next($step);
    }

    #[PossibleAction]
    public function actPass(int $activePlayerId): string
    {
        try {
            $this->game->services->passFeeding->run($activePlayerId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }

        return NextFeedingPlayer::class;
    }

    /** A player who left attacks when it can, else feeds, else stores fat, else passes (ZombieMoves). */
    function zombie(int $playerId): string
    {
        $move = $this->game->services->zombieMoves->feeding($playerId);

        return match ($move->kind) {
            ZombieMove::ATTACK => $this->actAttack($move->a, $move->b, $playerId),
            ZombieMove::TAKE_FOOD => $this->actTakeFood($move->a, $playerId),
            default => $this->actPass($playerId),
        };
    }
}
