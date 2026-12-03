<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

final readonly class TraitPlayed implements DomainEvent
{
    public function __construct(
        public int $playerId,
        public int $animalId,
        public int $cardId,
        public string $cardType,
        public string $traitId,
        public string $face,
        public int $foodNeed,
    ) {
    }

    public function name(): string
    {
        return 'trait_played';
    }

    public function data(): array
    {
        return [
            'player_id' => $this->playerId,
            'animal_id' => $this->animalId,
            'card_id' => $this->cardId,
            'card_type' => $this->cardType,
            'trait_id' => $this->traitId,
            'face' => $this->face,
            'food_need' => $this->foodNeed,
        ];
    }
}
