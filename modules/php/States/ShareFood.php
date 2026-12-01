<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\Actions\Types\StringParam;
use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\TurnStep;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Game;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text\UserMessages;

/**
 * The feeding player makes a pick about food passed on by pairwise traits (open-questions.md, item 48):
 * which trait runs first, or which animal gets a red token when the bank has too few.
 * Same active player as Feeding.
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
            description: clienttranslate('${actplayer} must choose how food is passed on'),
            descriptionMyTurn: clienttranslate('${you} must choose how food is passed on'),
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
            $step = $this->game->services->shareFood->run($activePlayerId, $animalId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }

        return self::next($step);
    }

    #[PossibleAction]
    public function actShareOrder(#[StringParam(alphanum: true)] string $traitId, int $activePlayerId): string
    {
        try {
            $step = $this->game->services->shareFood->runOrder($activePlayerId, $traitId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }

        return self::next($step);
    }

    /** A player who left takes the first choice. */
    function zombie(int $playerId): string
    {
        return self::next($this->game->services->shareFood->zombie($playerId));
    }

    public static function next(TurnStep $step): string
    {
        return match ($step) {
            TurnStep::SharePick => ShareFood::class,
            TurnStep::Continue => Feeding::class,
            TurnStep::Done => NextFeedingPlayer::class,
        };
    }
}
