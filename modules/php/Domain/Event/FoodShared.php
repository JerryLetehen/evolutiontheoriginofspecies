<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGiven;

/**
 * A pairwise trait passed a token on (Communication: red from the food bank, Cooperation: blue).
 * to_fat: the animal was FED and stored it as fat. food_bank: bank size right after.
 */
final readonly class FoodShared implements DomainEvent
{
    public function __construct(
        public FoodGiven $given,
    ) {
    }

    public function name(): string
    {
        return 'food_shared';
    }

    public function data(): array
    {
        $g = $this->given;

        return [
            'animal_id' => $g->animalId,
            'owner_id' => $g->ownerId,
            'from_animal_id' => (int) $g->fromAnimalId,
            'trait_id' => (string) $g->traitId,
            'link_card_id' => (int) $g->linkCardId,
            'red' => $g->red,
            'to_fat' => $g->outcome === 'fat',
            'food_bank' => $g->foodBank,
        ];
    }
}
