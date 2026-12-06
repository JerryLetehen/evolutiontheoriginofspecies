<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\AnimalHibernated;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FoodDestroyed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FoodShared;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\TokenStolen;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\GrazingAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\HibernationAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\PiracyAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodChain;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/** @see docs/spec/open-questions.md item 35 */
final class FreeActions
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly FeedingOptions $options,
        private readonly GrazingAction $grazing = new GrazingAction(),
        private readonly PiracyAction $piracy = new PiracyAction(),
        private readonly HibernationAction $hibernation = new HibernationAction(),
        private readonly FoodChain $food = new FoodChain(),
    ) {
    }

    /** @return array{grazing: list<int>, piracy: array<int, list<int>>, hibernation: list<int>} */
    public function options(int $playerId): array
    {
        $board = $this->boards->load();
        $closed = $this->options->isClosed($board);

        return [
            'grazing' => $this->grazing->options($board, $playerId),
            'piracy' => $closed ? [] : $this->piracy->options($board, $playerId),
            'hibernation' => $closed ? [] : $this->hibernation->options($board, $playerId),
        ];
    }

    public function graze(int $playerId, int $animalId): TurnStep
    {
        $board = $this->boards->load();
        $cardId = $this->grazing->apply($board, $playerId, $animalId);
        $this->boards->save($board);
        $this->events->publish(new FoodDestroyed($playerId, $animalId, $cardId, $board->foodBank));

        return $this->after($board, $playerId);
    }

    public function pirate(int $playerId, int $pirateId, int $victimId): TurnStep
    {
        $board = $this->boards->load();
        $this->assertOpen($board);
        [$cardId, $red] = $this->piracy->apply($board, $playerId, $pirateId, $victimId);
        $wave = $this->food->give($board, $pirateId, red: false);
        if ($wave->pending !== null) {
            $wave->pending->afterFreeAction = true;
        }
        $board->share = $wave->pending;
        $this->boards->save($board);

        $this->events->publish(new TokenStolen(
            $playerId,
            $pirateId,
            $cardId,
            $victimId,
            $board->animal($victimId)->ownerId,
            $red,
            $wave->first()?->outcome ?? 'lost',
        ));
        foreach ($wave->shared() as $given) {
            $this->events->publish(new FoodShared($given));
        }

        return $wave->pending !== null ? TurnStep::SharePick : $this->after($board, $playerId);
    }

    public function hibernate(int $playerId, int $animalId): TurnStep
    {
        $board = $this->boards->load();
        $this->assertOpen($board);
        $cardId = $this->hibernation->apply($board, $playerId, $animalId);
        $board->act->acted();
        $this->boards->save($board);
        $this->events->publish(new AnimalHibernated($playerId, $animalId, $cardId, $board->turnNo));

        return $this->after($board, $playerId);
    }

    /** After a closing action only Grazing is allowed (item 35). */
    private function assertOpen(Board $board): void
    {
        if ($this->options->isClosed($board)) {
            throw new RuleViolation(RuleViolation::ACTION_NOT_ALLOWED);
        }
    }

    public function after(Board $board, int $playerId): TurnStep
    {
        return $this->options->turnOver($board, $playerId) ? TurnStep::Done : TurnStep::Continue;
    }
}
