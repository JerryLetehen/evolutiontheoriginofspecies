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

/** @see docs/spec/03-traits.md */
final class Predation
{
    public const EATEN_REWARD = 2;

    public function __construct(
        private readonly AttackRule $attackRule,
        private readonly FoodChain $food = new FoodChain(),
    ) {
    }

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

        // @see docs/spec/open-questions.md items 39, 43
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
     * @see docs/spec/open-questions.md item 36
     * @see docs/spec/open-questions.md item 49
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
