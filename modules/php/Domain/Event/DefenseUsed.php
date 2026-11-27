<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\DefenseApplied;

/**
 * An attacked animal used a defense. result: escaped, failed, redirected or trait_dropped.
 * roll: die roll, 0 if none. new_target_id, dropped_card_id: 0 if none.
 * blue_gained, fat_gained, blue_lost: what the attacker got when the attack ended without eating.
 */
final readonly class DefenseUsed implements DomainEvent
{
    public function __construct(
        public DefenseApplied $applied,
    ) {
    }

    public function name(): string
    {
        return 'defense_used';
    }

    public function data(): array
    {
        $a = $this->applied;

        return [
            'trait_id' => $a->traitId,
            'card_id' => $a->cardId,
            'card_used' => $a->cardUsed,
            'animal_id' => $a->animalId,
            'owner_id' => $a->ownerId,
            'food_need' => $a->foodNeed,
            'attacker_id' => $a->attackerId,
            'attacker_owner_id' => $a->attackerOwnerId,
            'result' => $a->result->outcome->value,
            'roll' => $a->result->roll,
            'new_target_id' => $a->result->newTargetId ?? 0,
            'dropped_card_id' => $a->result->droppedCardId ?? 0,
            'dropped_trait_id' => $a->droppedTraitId ?? '',
            'blue_gained' => $a->blueGained,
            'fat_gained' => $a->fatGained,
            'blue_lost' => $a->blueLost,
        ];
    }
}
