<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** A pairwise trait was played between two animals. For Symbiosis, animal_a is the symbiont. */
final readonly class PairTraitPlayed implements DomainEvent
{
    public function __construct(
        public int $playerId,
        public int $cardId,
        public string $cardType,
        public string $traitId,
        public string $face,
        public int $animalA,
        public int $animalB,
        /** Symbiosis: the link has a direction, animal_a to animal_b. */
        public bool $directed = false,
    ) {
    }

    public function name(): string
    {
        return 'pair_trait_played';
    }

    public function data(): array
    {
        return [
            'player_id' => $this->playerId,
            'card_id' => $this->cardId,
            'card_type' => $this->cardType,
            'trait_id' => $this->traitId,
            'face' => $this->face,
            'animal_a' => $this->animalA,
            'animal_b' => $this->animalB,
            'directed' => $this->directed,
        ];
    }
}
