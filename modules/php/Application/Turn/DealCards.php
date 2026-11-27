<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\CardsDealt;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\LastTurnStarted;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\DrawRule;

/**
 * Draw phase: deal one card at a time, clockwise from the first player, until everyone has
 * their share or the deck is empty. Then clear the food tokens. An empty deck makes the next
 * turn the last one (open-questions.md, item 9).
 */
final class DealCards
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly CardZones $cards,
        private readonly EventBus $events,
        private readonly DrawRule $rule,
    ) {
    }

    public function run(): void
    {
        $board = $this->boards->load();

        $handCounts = [];
        foreach ($board->players() as $playerId) {
            $handCounts[$playerId] = $this->cards->handCount($playerId);
        }
        $toDraw = $this->rule->cardsToDraw($board, $handCounts);

        /** @var array<int, list<int>> $dealt player id => card ids */
        $dealt = array_fill_keys(array_keys($toDraw), []);
        $deckEmpty = false;
        while (!$deckEmpty && array_sum($toDraw) > 0) {
            foreach ($toDraw as $playerId => $left) {
                if ($left === 0) {
                    continue;
                }
                $cardId = $this->cards->drawOne($playerId);
                if ($cardId === null) {
                    $deckEmpty = true;
                    break;
                }
                $dealt[$playerId][] = $cardId;
                $toDraw[$playerId]--;
            }
        }

        foreach ($board->animals() as $animal) {
            $animal->clearFood();
            $animal->resetUsedTraits();
        }

        $lastTurnNow = !$board->lastTurn && $this->cards->deckCount() === 0;
        if ($lastTurnNow) {
            $board->lastTurn = true;
        }
        $this->boards->save($board);

        foreach ($dealt as $playerId => $cardIds) {
            if ($cardIds === []) {
                continue;
            }
            $this->events->publish(new CardsDealt(
                $playerId,
                array_map(fn (int $id): array => ['id' => $id, 'type' => $this->cards->cardType($id)], $cardIds),
                $this->cards->handCount($playerId),
                $this->cards->deckCount(),
            ));
        }
        if ($lastTurnNow) {
            $this->events->publish(new LastTurnStarted($board->turnNo + 1));
        }
    }
}
