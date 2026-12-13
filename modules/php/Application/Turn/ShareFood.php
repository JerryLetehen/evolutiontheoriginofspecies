<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FoodShared;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodChain;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodWave;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\ShareMove;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\ShareWave;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * The owner of the animals picks which pairwise link fires next, and in which direction.
 * The owner may not be the player whose turn it is (an attack, a Scavenger).
 *
 * @see docs/spec/open-questions.md item 48
 */
final class ShareFood
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly AttackFlow $attackFlow,
        private readonly FoodChain $food = new FoodChain(),
        private readonly FeedingOptions $options = new FeedingOptions(),
    ) {
    }

    /** The player who must pick now, or null when no pick waits. */
    public function picker(): ?int
    {
        return $this->boards->load()->share?->ownerId;
    }

    /** @return list<ShareMove> */
    public function options(): array
    {
        $board = $this->boards->load();

        return $this->food->moves($board, $this->pending($board));
    }

    public function run(int $playerId, int $linkCardId, int $animalId): TurnStep
    {
        $board = $this->boards->load();
        $wave = $this->pending($board);
        if ($wave->ownerId !== $playerId) {
            throw new RuleViolation(RuleViolation::NO_SHARE);
        }

        return $this->finish($board, $playerId, $wave, $this->food->pick($board, $wave, $linkCardId, $animalId));
    }

    public function zombie(int $playerId): TurnStep
    {
        $first = $this->options()[0];

        return $this->run($playerId, $first->linkCardId, $first->toAnimalId);
    }

    private function finish(Board $board, int $playerId, ShareWave $wave, FoodWave $result): TurnStep
    {
        $board->share = $result->pending;
        $this->boards->save($board);
        foreach ($result->shared() as $given) {
            $this->events->publish(new FoodShared($given));
        }
        if ($result->pending === null && $wave->afterEatBy !== null) {
            $this->attackFlow->afterEat($board, $wave->afterEatBy);
        }

        if ($board->share !== null) {
            return TurnStep::SharePick;
        }
        if (!$wave->afterFreeAction) {
            return TurnStep::Done;
        }

        return $this->options->turnOver($board, $playerId) ? TurnStep::Done : TurnStep::Continue;
    }

    private function pending(Board $board): ShareWave
    {
        if ($board->share === null) {
            throw new RuleViolation(RuleViolation::NO_SHARE);
        }

        return $board->share;
    }
}
