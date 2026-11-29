<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FoodShared;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FoodTaken;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodChain;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Feeding: take one red token from the food bank and put it on one of your animals.
 * A FED animal with an empty Fat Tissue stores it as fat. Communication and Cooperation then pass food on.
 * If the owner must pick who gets a red token (item 48), the sharing waits on the board (ShareFood state).
 */
final class TakeFood
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly FeedingOptions $options,
        private readonly FoodChain $food = new FoodChain(),
    ) {
    }

    /** @return list<int> animal ids the player may feed now (for getArgs) */
    public function options(int $playerId): array
    {
        return $this->options->takeFood($this->boards->load(), $playerId);
    }

    /** Returns true if the owner must now pick who gets a shared red token. */
    public function run(int $playerId, int $animalId): bool
    {
        $board = $this->boards->load();
        if (!in_array($animalId, $this->options->takeFood($board, $playerId), true)) {
            throw new RuleViolation(RuleViolation::ANIMAL_CANNOT_EAT);
        }

        $board->foodBank--;
        $wave = $this->food->give($board, $animalId, red: true);
        $board->share = $wave->pending;
        $this->boards->save($board);

        $first = $wave->first();
        $this->events->publish(new FoodTaken($playerId, $animalId, (int) $first?->foodBank, toFat: $first?->outcome === 'fat'));
        foreach ($wave->shared() as $given) {
            $this->events->publish(new FoodShared($given));
        }

        return $wave->pending !== null;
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
