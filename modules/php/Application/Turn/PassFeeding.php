<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\PlayerPassed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

final class PassFeeding
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly FeedingOptions $options,
        private readonly LeaveFeeding $leave,
    ) {
    }

    public function mayPass(int $playerId): bool
    {
        return $this->options->mayPass($this->boards->load(), $playerId);
    }

    public function mayEndTurn(int $playerId): bool
    {
        return $this->options->mayEndTurn($this->boards->load(), $playerId);
    }

    /** True after a closing action while Grazing is still possible. */
    public function mayContinue(int $playerId): bool
    {
        return $this->options->mayContinue($this->boards->load(), $playerId);
    }

    /**
     * Ends the turn after a closing action, or skips the round when only optional moves are left. Unlike Pass, the player plays again next round.
     *
     * @see docs/spec/open-questions.md item 35
     */
    public function endTurn(int $playerId): void
    {
        $board = $this->boards->load();
        if (!$this->options->mayEndTurn($board, $playerId)) {
            throw new RuleViolation(RuleViolation::ACTION_NOT_ALLOWED);
        }
        $board->act->flag(FeedingOptions::TURN_ENDED);
        $this->boards->save($board);
    }

    public function run(int $playerId): void
    {
        $board = $this->boards->load();
        if (!$this->options->mayPass($board, $playerId)) {
            throw new RuleViolation(
                $this->options->hasForcedAction($board, $playerId) ? RuleViolation::MUST_TAKE_FOOD : RuleViolation::MUST_CLOSE_TURN
            );
        }

        $events = $this->leave->apply($board, $playerId);
        $board->pass($playerId);
        $this->boards->save($board);

        foreach ($events as $event) {
            $this->events->publish($event);
        }
        $this->events->publish(new PlayerPassed($playerId, Phase::Feeding));
    }
}
