<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * A Carnivorous attack, from start to the after-eat reactions (docs/spec/03-traits.md).
 * Slice 3 has no defenses, so a legal attack always eats the target.
 */
final class Predation
{
    public const EATEN_REWARD = 2;
    public const POISONOUS = 'poisonous';
    public const SCAVENGER = 'scavenger';

    public function __construct(
        private readonly AttackRule $attackRule,
    ) {
    }

    public function eat(Board $board, int $attackerId, int $targetId): EatResult
    {
        if (!$board->hasAnimal($attackerId) || !$board->hasAnimal($targetId)) {
            throw new RuleViolation(RuleViolation::ATTACK_NOT_ALLOWED);
        }
        $attacker = $board->animal($attackerId);
        if (!in_array($targetId, $this->attackRule->targets($board, $attacker), true)) {
            throw new RuleViolation(RuleViolation::ATTACK_NOT_ALLOWED);
        }

        // One attack per Carnivorous per turn, whatever the result.
        $attacker->trait(AttackRule::CARNIVOROUS)->used = true;

        $victim = $board->animal($targetId);
        $victimCards = $victim->cardIds();
        $victimOwner = $victim->ownerId;
        $poisonous = $victim->has(self::POISONOUS);
        $board->removeAnimal($targetId);

        // 2 blue tokens: food first, then fat. A token the attacker cannot take is lost (item 36).
        $gained = 0;
        $fat = 0;
        $lost = 0;
        for ($i = 0; $i < self::EATEN_REWARD; $i++) {
            match ($attacker->receive(red: false)) {
                'food' => $gained++,
                'fat' => $fat++,
                default => $lost++,
            };
        }

        if ($poisonous) {
            $board->poison($attackerId);
        }

        // Scavenger: the first one in order that can still take a token gets 1 blue (items 39, 43).
        $scavenger = null;
        $scavengerFat = false;
        foreach ($board->animalsClockwiseFrom($attacker->ownerId) as $animal) {
            if ($animal->has(self::SCAVENGER) && $animal->canReceive()) {
                $scavengerFat = $animal->receive(red: false) === 'fat';
                $scavenger = $animal;
                break;
            }
        }

        return new EatResult(
            attackerId: $attackerId,
            attackerOwnerId: $attacker->ownerId,
            victimId: $targetId,
            victimOwnerId: $victimOwner,
            victimCardIds: $victimCards,
            blueGained: $gained,
            fatGained: $fat,
            blueLost: $lost,
            attackerPoisoned: $poisonous,
            scavengerId: $scavenger?->id,
            scavengerOwnerId: $scavenger?->ownerId,
            scavengerStoredFat: $scavengerFat,
        );
    }
}
