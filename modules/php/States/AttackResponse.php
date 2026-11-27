<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\EvolutionTheOriginofSpecies\Game;

/**
 * The defender answers an attack. Slice 0 stub: no attack exists yet.
 * Enter it from Studio with debug_enterAttackResponse to test the change of active player.
 */
class AttackResponse extends GameState
{
    function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: 42,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must answer the attack'),
            descriptionMyTurn: clienttranslate('${you} must answer the attack'),
        );
    }

    public function getArgs(): array
    {
        return [];
    }

    #[PossibleAction]
    public function actDecline(int $activePlayerId): string
    {
        // The feeding order picks the next player from the cursor, so the attacker's turn is not lost.
        return NextFeedingPlayer::class;
    }

    /** A defender who left the game uses no defense. */
    function zombie(int $playerId): string
    {
        return $this->actDecline($playerId);
    }
}
