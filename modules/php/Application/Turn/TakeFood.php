<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FoodTaken;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/** Feeding: take one red token from the food bank and put it on one of your animals. */
final class TakeFood
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly FeedingOptions $options,
    ) {
    }

    /** @return list<int> animal ids the player may feed now (for getArgs) */
    public function options(int $playerId): array
    {
        return $this->options->takeFood($this->boards->load(), $playerId);
    }

    public function run(int $playerId, int $animalId): void
    {
        $board = $this->boards->load();
        if (!in_array($animalId, $this->options->takeFood($board, $playerId), true)) {
            throw new RuleViolation(RuleViolation::ANIMAL_CANNOT_EAT);
        }

        $board->foodBank--;
        $board->animal($animalId)->addRed();
        $this->boards->save($board);

        $this->events->publish(new FoodTaken($playerId, $animalId, $board->foodBank));
    }

    /** Passing in feeding is allowed only when the player has no forced action. */
    public function assertMayPass(int $playerId): void
    {
        if ($this->options->hasForcedAction($this->boards->load(), $playerId)) {
            throw new RuleViolation(RuleViolation::MUST_TAKE_FOOD);
        }
    }
}
