<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Link;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodChain;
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

        // The attacker's chain first, then the Scavenger's (open-questions.md item 48).
        if ($board->share !== null) {
            $board->share->afterEatBy = $attacker->ownerId;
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
            shared: $reward->shared,
            scavenger: $board->share === null ? $this->scavenge($board, $attacker->ownerId) : null,
        );
    }

    /**
     * The first Scavenger clockwise from the attacker's owner that can take the token gets it.
     * A chain that needs a pick waits in $board->share.
     *
     * @see docs/spec/open-questions.md items 39, 43
     */
    public function scavenge(Board $board, int $attackerOwnerId): ?Scavenged
    {
        foreach ($board->animalsClockwiseFrom($attackerOwnerId) as $animal) {
            if ($animal->has(Scavenger::ID) && $this->food->gate()->canReceive($board, $animal)) {
                $wave = $this->food->give($board, $animal->id, red: false);
                $board->share = $wave->pending;

                return new Scavenged($animal->id, $animal->ownerId, $wave->first()?->outcome === 'fat', $wave->shared());
            }
        }

        return null;
    }

    /**
     * The tokens arrive together, so each pairwise link carries all the attacker got (item 49).
     * A chain that needs a pick waits in $board->share.
     *
     * @see docs/spec/open-questions.md items 36, 49
     */
    public function reward(Board $board, int $attackerId, int $tokens): Reward
    {
        $out = ['food' => 0, 'fat' => 0, 'lost' => 0];
        $wave = $this->food->give($board, $attackerId, red: false, tokens: $tokens);
        foreach ($wave->given as $given) {
            if ($given->linkCardId === null) {
                $out[$given->outcome]++;
            }
        }
        $board->share = $wave->pending;

        return new Reward($out['food'], $out['fat'], $out['lost'], $wave->shared());
    }
}
