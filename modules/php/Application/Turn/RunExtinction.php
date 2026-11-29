<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Link;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\AnimalDied;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\ExtinctionRule;

/** Extinction: unfed and poisoned animals die. Their cards (animal, traits, pairwise traits) go to the owner's discard pile. */
final class RunExtinction
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly CardZones $cards,
        private readonly EventBus $events,
        private readonly ExtinctionRule $rule,
    ) {
    }

    /** @return bool true if this was the last turn, so the game goes to the final score */
    public function run(): bool
    {
        $board = $this->boards->load();
        $died = [];
        foreach ($this->rule->doomed($board) as $animal) {
            $reason = $this->rule->reason($board, $animal);
            $links = $board->removeAnimal($animal->id);
            $this->cards->discard(
                [...$animal->cardIds(), ...array_map(static fn (Link $l): int => $l->cardId, $links)],
                $animal->ownerId,
            );
            $died[] = new AnimalDied($animal->ownerId, $animal->id, $reason);
        }
        $board->clearPoison();
        $board->foodBank = 0;   // leftover red tokens are removed at the end of feeding
        $this->boards->save($board);

        foreach ($died as $event) {
            $this->events->publish($event);
        }

        return $board->lastTurn;
    }
}
