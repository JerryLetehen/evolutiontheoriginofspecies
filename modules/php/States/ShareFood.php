<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\TurnStep;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\ShareMove;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Game;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text\UserMessages;

/** @see docs/spec/open-questions.md item 48 */
class ShareFood extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: 43,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must choose how food is passed on'),
            descriptionMyTurn: clienttranslate('${you} must choose how food is passed on'),
        );
    }

    public function getArgs(): array
    {
        return [
            'moves' => array_map(
                static fn (ShareMove $m): array => [
                    'linkId' => $m->linkCardId,
                    'traitId' => $m->traitId,
                    'fromAnimalId' => $m->fromAnimalId,
                    'toAnimalId' => $m->toAnimalId,
                ],
                $this->game->services->shareFood->options(),
            ),
        ];
    }

    #[PossibleAction]
    public function actShareFood(int $linkId, int $animalId, int $activePlayerId): string
    {
        try {
            $step = $this->game->services->shareFood->run($activePlayerId, $linkId, $animalId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }
        $this->game->giveExtraTime($activePlayerId);

        return self::next($this->game, $step);
    }

    function zombie(int $playerId): string
    {
        return self::next($this->game, $this->game->services->shareFood->zombie($playerId));
    }

    public static function next(Game $game, TurnStep $step): string
    {
        return match ($step) {
            TurnStep::SharePick => self::enter($game),
            TurnStep::Continue => Feeding::class,
            TurnStep::Done => NextFeedingPlayer::class,
        };
    }

    /** The pick goes to the owner of the animals, who may not be the active player. */
    public static function enter(Game $game): string
    {
        $picker = $game->services->shareFood->picker();
        if ($picker !== null) {
            $game->gamestate->changeActivePlayer($picker);
        }

        return ShareFood::class;
    }

    /** After an attack: a pick if one waits, else the next player. */
    public static function afterAttack(Game $game): string
    {
        return $game->services->shareFood->picker() === null ? NextFeedingPlayer::class : self::enter($game);
    }
}
