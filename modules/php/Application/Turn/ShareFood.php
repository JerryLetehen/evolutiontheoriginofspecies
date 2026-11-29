<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FoodShared;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodChain;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\ShareWave;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * ShareFood: more Communication links want a red token than the food bank has, so the owner picks
 * which animal gets the next one (open-questions.md, item 48). Then the sharing goes on.
 */
final class ShareFood
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly FoodChain $food = new FoodChain(),
    ) {
    }

    /** @return array{fromAnimalId: int, animalIds: list<int>} */
    public function options(): array
    {
        $board = $this->boards->load();
        $wave = $this->pending($board);

        return [
            'fromAnimalId' => (int) $wave->current[0],
            'animalIds' => $this->food->choices($board, $wave),
        ];
    }

    /** Returns true if another pick waits. */
    public function run(int $playerId, int $animalId): bool
    {
        $board = $this->boards->load();
        $wave = $this->pending($board);
        if (!$board->hasAnimal($animalId) || $board->animal($animalId)->ownerId !== $playerId) {
            throw new RuleViolation(RuleViolation::WRONG_ANIMAL);
        }

        $result = $this->food->resume($board, $wave, $animalId);
        $board->share = $result->pending;
        $this->boards->save($board);
        foreach ($result->shared() as $given) {
            $this->events->publish(new FoodShared($given));
        }

        return $result->pending !== null;
    }

    /** A player who left picks the first animal. Returns like run(). */
    public function zombie(int $playerId): bool
    {
        return $this->run($playerId, $this->options()['animalIds'][0]);
    }

    private function pending(Board $board): ShareWave
    {
        if ($board->share === null || !$board->share->waitsForChoice() || $board->share->current === null) {
            throw new RuleViolation(RuleViolation::NO_SHARE);
        }

        return $board->share;
    }
}
