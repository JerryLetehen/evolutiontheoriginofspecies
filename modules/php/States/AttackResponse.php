<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\States;

use Bga\GameFramework\Actions\Types\StringParam;
use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\DefenseOption;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Game;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text\UserMessages;

/**
 * The owner of the attacked animal answers the attack (docs/spec/02-game-loop.md, Interrupts).
 * Feeding makes the defender active before it comes here. Only entered when the defender has a choice.
 * When the attack is over, NextFeedingPlayer goes on from the attacker (the cursor did not move).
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
        $options = $this->game->services->defend->options();

        return [
            'attackerId' => $options['attackerId'],
            'targetId' => $options['targetId'],
            'canDecline' => $options['canDecline'],
            'defenses' => array_map(
                static fn (DefenseOption $o): array => [
                    'traitId' => $o->traitId,
                    'cardId' => $o->cardId,
                    'forced' => $o->forced,
                    'kind' => $o->kind->value,
                    'choices' => $o->choices,
                ],
                $options['defenses'],
            ),
        ];
    }

    #[PossibleAction]
    public function actDefend(#[StringParam(alphanum: true)] string $traitId, int $choice, int $activePlayerId): string
    {
        try {
            $defenderId = $this->game->services->defend->run($activePlayerId, $traitId, $choice);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }
        $this->game->giveExtraTime($activePlayerId);

        // Still a choice to make (for example Tail Loss after a failed Running): ask again.
        return $defenderId === null ? NextFeedingPlayer::class : AttackResponse::class;
    }

    #[PossibleAction]
    public function actDecline(int $activePlayerId): string
    {
        try {
            $this->game->services->defend->decline($activePlayerId);
        } catch (RuleViolation $e) {
            throw UserMessages::exception($e);
        }

        return NextFeedingPlayer::class;
    }

    /** A defender who left: forced defenses use the first legal choice, optional ones are not used (items 15, 45). */
    function zombie(int $playerId): string
    {
        return $this->game->services->defend->zombie($playerId) === null
            ? NextFeedingPlayer::class
            : AttackResponse::class;
    }
}
