<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * A Carnivorous attack: the start (steps 1 and 2 of the attack pipeline, docs/spec/03-traits.md)
 * and the eating with its reactions (steps 4 and 5). Defenses (step 3) run in between, in AttackResolver.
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

    /** Checks the attack and uses the Carnivorous: one attack per Carnivorous per turn, whatever the result. */
    public function begin(Board $board, int $attackerId, int $targetId): void
    {
        if (!$board->hasAnimal($attackerId) || !$board->hasAnimal($targetId)) {
            throw new RuleViolation(RuleViolation::ATTACK_NOT_ALLOWED);
        }
        $attacker = $board->animal($attackerId);
        if (!in_array($targetId, $this->attackRule->targets($board, $attacker), true)) {
            throw new RuleViolation(RuleViolation::ATTACK_NOT_ALLOWED);
        }
        $attacker->trait(AttackRule::CARNIVOROUS)->used = true;
    }

    /** The target is eaten. Call after begin() and the defenses; the target may have changed (Mimicry). */
    public function eat(Board $board, int $attackerId, int $targetId): EatResult
    {
        $attacker = $board->animal($attackerId);
        $victim = $board->animal($targetId);
        $victimCards = $victim->cardIds();
        $victimOwner = $victim->ownerId;
        $poisonous = $victim->has(self::POISONOUS);
        $board->removeAnimal($targetId);

        [$gained, $fat, $lost] = self::reward($attacker, self::EATEN_REWARD);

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

    /**
     * Gives blue tokens to the attacker: food first, then fat. A token it cannot take is lost (item 36).
     *
     * @return array{int, int, int} food, fat, lost
     */
    public static function reward(Animal $attacker, int $tokens): array
    {
        $out = ['food' => 0, 'fat' => 0, 'lost' => 0];
        for ($i = 0; $i < $tokens; $i++) {
            $out[$attacker->receive(red: false)]++;
        }

        return [$out['food'], $out['fat'], $out['lost']];
    }
}
