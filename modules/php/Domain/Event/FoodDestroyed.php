<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** Grazing destroyed 1 red token in the food bank. food_bank: tokens left. */
final readonly class FoodDestroyed implements DomainEvent
{
    public function __construct(
        public int $playerId,
        public int $animalId,
        public int $cardId,
        public int $foodBank,
    ) {
    }

    public function name(): string
    {
        return 'food_destroyed';
    }

    public function data(): array
    {
        return [
            'player_id' => $this->playerId,
            'animal_id' => $this->animalId,
            'card_id' => $this->cardId,
            'food_bank' => $this->foodBank,
        ];
    }
}
