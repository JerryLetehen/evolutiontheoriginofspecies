<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** Hibernation Ability: the animal counts as FED for this turn. Its card is turned (used). */
final readonly class AnimalHibernated implements DomainEvent
{
    public function __construct(
        public int $playerId,
        public int $animalId,
        public int $cardId,
        public int $turnNo,
    ) {
    }

    public function name(): string
    {
        return 'animal_hibernated';
    }

    public function data(): array
    {
        return [
            'player_id' => $this->playerId,
            'animal_id' => $this->animalId,
            'card_id' => $this->cardId,
            'turn_no' => $this->turnNo,
        ];
    }
}
