<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\AnimalPlayed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Development: play a card from the hand as a new animal (back side up), at any place in the
 * player's row: before, between or after the existing animals.
 */
final class PlayAnimal
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly CardZones $cards,
        private readonly EventBus $events,
    ) {
    }

    /** @param int|null $position 1 = leftmost, null = rightmost */
    public function run(int $playerId, int $cardId, ?int $position = null): void
    {
        if (!in_array($cardId, $this->cards->hand($playerId), true)) {
            throw new RuleViolation(RuleViolation::CARD_NOT_IN_HAND);
        }

        $board = $this->boards->load();
        if ($position !== null && ($position < 1 || $position > $board->slotCount($playerId))) {
            throw new RuleViolation(RuleViolation::WRONG_PLACE);
        }
        $animal = $board->addAnimal($cardId, $playerId, $position);
        $this->cards->toAnimal($cardId, $playerId);
        $this->boards->save($board);

        $this->events->publish(new AnimalPlayed($playerId, $animal->id, $animal->position()));
    }
}
