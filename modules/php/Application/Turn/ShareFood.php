<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FoodShared;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodChain;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodWave;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\ShareWave;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * ShareFood: the owner of the animal that got food makes a pick, then the sharing goes on
 * (open-questions.md, item 48):
 * - order: more than one pairwise trait would fire, so the owner picks which runs first;
 * - animal: more Communication links want a red token than the food bank has, so the owner picks who gets it.
 */
final class ShareFood
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly FoodChain $food = new FoodChain(),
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

    /** The owner picked the animal that gets the red token. Returns true if another pick waits. */
    public function run(int $playerId, int $animalId): bool
    {
        $board = $this->loadFor($playerId);

        return $this->finish($board, $this->food->resume($board, $this->pending($board), $animalId));
    }

    /** The owner picked which pairwise trait runs first. Returns true if another pick waits. */
    public function runOrder(int $playerId, string $traitId): bool
    {
        $board = $this->loadFor($playerId);

        return $this->finish($board, $this->food->resumeOrder($board, $this->pending($board), $traitId));
    }

    /** A player who left takes the first choice (default order: Communication first). Returns like run(). */
    public function zombie(int $playerId): bool
    {
        $options = $this->options();

        return $options['kind'] === ShareWave::PICK_ORDER
            ? $this->runOrder($playerId, $options['traitIds'][0])
            : $this->run($playerId, $options['animalIds'][0]);
    }

    private function finish(Board $board, FoodWave $result): bool
    {
        $board->share = $result->pending;
        $this->boards->save($board);
        foreach ($result->shared() as $given) {
            $this->events->publish(new FoodShared($given));
        }

        return $result->pending !== null;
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
