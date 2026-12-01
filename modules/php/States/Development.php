<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\ZombieMove;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Game;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text\UserMessages;

/**
 * Development phase: play a card as an animal or as a trait, or pass.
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

    /**
     * mustPlay hides the Pass button. Trait targets depend on the hand, so they are private:
     * only the active player gets them, under _private.
     */
    public function getArgs(int $activePlayerId): array
    {
        return [
            'mustPlay' => $this->game->services->passDevelopment->mustPlay($activePlayerId),
            '_private' => [
                $activePlayerId => [
                    'traitTargets' => $this->game->services->playTrait->options($activePlayerId),
                    'pairTargets' => $this->game->services->playTrait->pairOptions($activePlayerId),
                ],
            ],
        ];
    }

    #[PossibleAction]
    public function actPlayTrait(int $cardId, int $animalId, string $face, int $activePlayerId): string
    {
        $side = Face::tryFrom($face);
        if ($side === null) {
            throw UserMessages::exception(new RuleViolation(RuleViolation::TRAIT_NOT_AVAILABLE));
        }
        try {
            $this->game->services->playTrait->run($activePlayerId, $cardId, $animalId, $side);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }
        $this->game->giveExtraTime($activePlayerId);

        return NextDevelopmentPlayer::class;
    }

    /** A pairwise trait between two own animals. For Symbiosis, animalId is the symbiont. */
    #[PossibleAction]
    public function actPlayPairTrait(int $cardId, int $animalId, int $partnerId, string $face, int $activePlayerId): string
    {
        $side = Face::tryFrom($face);
        if ($side === null) {
            throw UserMessages::exception(new RuleViolation(RuleViolation::TRAIT_NOT_AVAILABLE));
        }
        try {
            $this->game->services->playTrait->runPair($activePlayerId, $cardId, $animalId, $partnerId, $side);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }
        $this->game->giveExtraTime($activePlayerId);

        return NextDevelopmentPlayer::class;
    }

    #[PossibleAction]
    public function actPlayAnimal(int $cardId, int $position, int $activePlayerId): string
    {
        try {
            $this->game->services->playAnimal->run($activePlayerId, $cardId, $position);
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

    /** A player who left plays its cards as animals, then passes (ZombieMoves). */
    function zombie(int $playerId): string
    {
        $move = $this->game->services->zombieMoves->development($playerId);

        return $move->kind === ZombieMove::ANIMAL
            ? $this->actPlayAnimal($move->a, $move->b, $playerId)
            : $this->actPass($playerId);
    }
}
