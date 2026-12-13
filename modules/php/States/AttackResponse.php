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

/** @see docs/spec/02-game-loop.md */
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
            'defenses' => array_map(
                static fn (DefenseOption $o): array => [
                    'traitId' => $o->traitId,
                    'cardId' => $o->cardId,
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

        return $defenderId === null ? ShareFood::afterAttack($this->game) : AttackResponse::class;
    }

    /** @see docs/spec/open-questions.md items 15, 45 */
    function zombie(int $playerId): string
    {
        return $this->game->services->defend->zombie($playerId) === null
            ? ShareFood::afterAttack($this->game)
            : AttackResponse::class;
    }
}
