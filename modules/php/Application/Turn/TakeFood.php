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

/** @see docs/spec/open-questions.md item 48 */
final class TakeFood
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly FeedingOptions $options,
        private readonly FoodChain $food = new FoodChain(),
    ) {
    }

    /** @return list<int> */
    public function options(int $playerId): array
    {
        return $this->options->takeFood($this->boards->load(), $playerId);
    }

    public function run(int $playerId, int $animalId): bool
    {
        $board = $this->boards->load();
        if (!in_array($animalId, $this->options->takeFood($board, $playerId), true)) {
            throw new RuleViolation(RuleViolation::ANIMAL_CANNOT_EAT);
        }

        $board->foodBank--;
        $board->act->flag(FeedingOptions::CLOSED);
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

    public function assertMayPass(int $playerId): void
    {
        if ($this->options->hasForcedAction($this->boards->load(), $playerId)) {
            throw new RuleViolation(RuleViolation::MUST_TAKE_FOOD);
        }
    }

    /** @return list<int> */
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
