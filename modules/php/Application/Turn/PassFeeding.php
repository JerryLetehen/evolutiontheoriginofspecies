<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Ends a feeding turn without leaving the phase (End turn, Skip round).
 * There is no manual Pass in the feeding phase: the game passes a player who has no useful move.
 *
 * @see docs/spec/open-questions.md items 35, 56
 */
final class PassFeeding
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly FeedingOptions $options,
    ) {
    }

    /** True after a closing action while Grazing is still possible. */
    public function mayContinue(int $playerId): bool
    {
        return $this->options->mayContinue($this->boards->load(), $playerId);
    }

    public function turnClosed(): bool
    {
        return $this->options->isClosed($this->boards->load());
    }

    public function mayEndTurn(int $playerId): bool
    {
        return $this->options->mayEndTurn($this->boards->load(), $playerId);
    }

    /**
     * End turn after a closing action, or Skip round when only optional moves are left.
     * A skip is counted: when every player still in the phase skips in a row, the phase ends.
     */
    public function endTurn(int $playerId): void
    {
        $board = $this->boards->load();
        if (!$this->options->mayEndTurn($board, $playerId)) {
            throw new RuleViolation(
                $this->options->hasForcedAction($board, $playerId) ? RuleViolation::MUST_TAKE_FOOD : RuleViolation::ACTION_NOT_ALLOWED
            );
        }
        $skipped = !$this->options->isClosed($board);
        $skips = $board->act->skips;
        $board->act->flag(FeedingOptions::TURN_ENDED);   // a flag counts as an action and resets the skips
        $board->act->skips = $skipped ? $skips + 1 : $skips;
        $this->boards->save($board);
    }
}
