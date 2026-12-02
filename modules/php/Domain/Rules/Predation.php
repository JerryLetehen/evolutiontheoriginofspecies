<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Link;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodChain;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGiven;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Carnivorous;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Poisonous;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Scavenger;

/**
 * A Carnivorous attack: the start (steps 1 and 2 of the attack pipeline, docs/spec/03-traits.md)
 * and the eating with its reactions (steps 4 and 5). Defenses (step 3) run in between, in AttackResolver.
 * Every token goes through FoodChain, so Cooperation passes it on and food gates apply.
 */
final class Predation
{
    public const EATEN_REWARD = 2;

    public function __construct(
        private readonly AttackRule $attackRule,
        private readonly FoodChain $food = new FoodChain(),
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
        $attacker->trait(Carnivorous::ID)->used = true;
    }

    /** The target is eaten. Call after begin() and the defenses; the target may have changed (Mimicry). */
    public function eat(Board $board, int $attackerId, int $targetId): EatResult
    {
        $attacker = $board->animal($attackerId);
        $victim = $board->animal($targetId);
        $victimCards = $victim->cardIds();
        $victimOwner = $victim->ownerId;
        $poisonous = $victim->has(Poisonous::ID);
        $links = $board->removeAnimal($targetId);
        array_push($victimCards, ...array_map(static fn (Link $l): int => $l->cardId, $links));

        $reward = $this->reward($board, $attackerId, self::EATEN_REWARD);

        if ($poisonous) {
            $board->poison($attackerId);
        }

        // Scavenger: the first one in order that can still take a token gets 1 blue (items 39, 43).
        $scavenger = null;
        $scavengerFat = false;
        $scavengerShared = [];
        foreach ($board->animalsClockwiseFrom($attacker->ownerId) as $animal) {
            if ($animal->has(Scavenger::ID) && $this->food->gate()->canReceive($board, $animal)) {
                $wave = $this->food->give($board, $animal->id, red: false);
                $scavengerFat = $wave->first()?->outcome === 'fat';
                $scavengerShared = $wave->shared();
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
            blueGained: $reward->food,
            fatGained: $reward->fat,
            blueLost: $reward->lost,
            attackerPoisoned: $poisonous,
            scavengerId: $scavenger?->id,
            scavengerOwnerId: $scavenger?->ownerId,
            scavengerStoredFat: $scavengerFat,
            shared: $reward->shared,
            scavengerShared: $scavengerShared,
        );
    }

    /**
     * Gives blue tokens to the attacker, one at a time: food first, then fat. A token it cannot take is
     * lost (item 36). Each token is its own original token for Cooperation (item 49).
     */
    public function reward(Board $board, int $attackerId, int $tokens): Reward
    {
        $out = ['food' => 0, 'fat' => 0, 'lost' => 0];
        /** @var list<FoodGiven> $shared */
        $shared = [];
        for ($i = 0; $i < $tokens; $i++) {
            $wave = $this->food->give($board, $attackerId, red: false);
            $out[$wave->first()?->outcome ?? 'lost']++;
            array_push($shared, ...$wave->shared());
        }

        return new Reward($out['food'], $out['fat'], $out['lost'], $shared);
    }
}
