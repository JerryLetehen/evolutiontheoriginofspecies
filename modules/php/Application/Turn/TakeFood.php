<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FoodTaken;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Feeding: take one red token from the food bank and put it on one of your animals.
 * A FED animal with an empty Fat Tissue stores it as fat.
 */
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
        $stored = $board->animal($animalId)->receive(red: true);
        $this->boards->save($board);

        $this->events->publish(new FoodTaken($playerId, $animalId, $board->foodBank, toFat: $stored === 'fat'));
    }

    /** Passing in feeding is allowed only when the player has no forced action. */
    public function assertMayPass(int $playerId): void
    {
        if ($this->options->hasForcedAction($this->boards->load(), $playerId)) {
            throw new RuleViolation(RuleViolation::MUST_TAKE_FOOD);
        }
    }

    /** @return list<int> animal ids that are not FED and may take food now (a forced take) */
    public function hungryOptions(int $playerId): array
    {
        $board = $this->boards->load();

        return array_values(array_filter(
            $this->options->takeFood($board, $playerId),
            static fn (int $id): bool => !$board->animal($id)->isFed()
        ));
    }

    public function mustTake(int $playerId): bool
    {
        return $this->options->hasForcedAction($this->boards->load(), $playerId);
    }
}
