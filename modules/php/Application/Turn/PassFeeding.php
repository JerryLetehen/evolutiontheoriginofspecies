<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\PlayerPassed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/** Feeding: pass, unless food must be taken. Hungry animals with enough fat eat it first. */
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
        return !$this->options->hasForcedAction($this->boards->load(), $playerId);
    }

    public function run(int $playerId): void
    {
        $board = $this->boards->load();
        if ($this->options->hasForcedAction($board, $playerId)) {
            throw new RuleViolation(RuleViolation::MUST_TAKE_FOOD);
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
