<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** A red token from the food bank was put on an animal. food_bank is what is left. to_fat: the animal was FED, so the token became fat. */
final readonly class FoodTaken implements DomainEvent
{
    public function __construct(
        public int $playerId,
        public int $animalId,
        public int $foodBank,
        public bool $toFat = false,
    ) {
    }

    public function name(): string
    {
        return 'food_taken';
    }

    public function data(): array
    {
        return ['player_id' => $this->playerId, 'animal_id' => $this->animalId, 'food_bank' => $this->foodBank, 'to_fat' => $this->toFat];
    }
}
