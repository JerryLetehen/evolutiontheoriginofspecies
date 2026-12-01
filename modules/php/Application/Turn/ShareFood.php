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
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\ShareWave;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * ShareFood: the owner of the animal that got food makes a pick, then the sharing goes on
 * (open-questions.md, item 48):
 * - order: more than one pairwise trait would fire, so the owner picks which runs first;
 * - animal: more Communication links want a red token than the food bank has, so the owner picks who gets it.
 * When the sharing is over, the feeding turn ends (the food came from a closing action), or goes on
 * (it came from a free action, Piracy).
 */
final class ShareFood
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly FoodChain $food = new FoodChain(),
        private readonly FeedingOptions $options = new FeedingOptions(),
    ) {
    }

    /** @return array{kind: string, fromAnimalId: int, animalIds: list<int>, traitIds: list<string>} */
    public function options(): array
    {
        $board = $this->boards->load();
        $wave = $this->pending($board);

        return [
            'kind' => $wave->choiceKind,
            'fromAnimalId' => (int) $wave->current[0],
            'animalIds' => $this->food->choices($board, $wave),
            'traitIds' => $this->food->orderChoices($wave),
        ];
    }

    /** The owner picked the animal that gets the red token. */
    public function run(int $playerId, int $animalId): TurnStep
    {
        $board = $this->loadFor($playerId);
        $wave = $this->pending($board);

        return $this->finish($board, $playerId, $wave->afterFreeAction, $this->food->resume($board, $wave, $animalId));
    }

    /** The owner picked which pairwise trait runs first. */
    public function runOrder(int $playerId, string $traitId): TurnStep
    {
        $board = $this->loadFor($playerId);
        $wave = $this->pending($board);

        return $this->finish($board, $playerId, $wave->afterFreeAction, $this->food->resumeOrder($board, $wave, $traitId));
    }

    /** A player who left takes the first choice (default order: Communication first). */
    public function zombie(int $playerId): TurnStep
    {
        $options = $this->options();

        return $options['kind'] === ShareWave::PICK_ORDER
            ? $this->runOrder($playerId, $options['traitIds'][0])
            : $this->run($playerId, $options['animalIds'][0]);
    }

    private function finish(Board $board, int $playerId, bool $afterFreeAction, FoodWave $result): TurnStep
    {
        $board->share = $result->pending;
        $this->boards->save($board);
        foreach ($result->shared() as $given) {
            $this->events->publish(new FoodShared($given));
        }

        if ($result->pending !== null) {
            return TurnStep::SharePick;
        }
        if (!$afterFreeAction) {
            return TurnStep::Done;
        }

        return $this->options->turnOver($board, $playerId) ? TurnStep::Done : TurnStep::Continue;
    }

    private function loadFor(int $playerId): Board
    {
        $board = $this->boards->load();
        $wave = $this->pending($board);
        if ($board->animal((int) $wave->current[0])->ownerId !== $playerId) {
            throw new RuleViolation(RuleViolation::WRONG_ANIMAL);
        }

        return $board;
    }

    private function pending(Board $board): ShareWave
    {
        if ($board->share === null || !$board->share->waitsForChoice() || $board->share->current === null) {
            throw new RuleViolation(RuleViolation::NO_SHARE);
        }

        return $board->share;
    }
}
