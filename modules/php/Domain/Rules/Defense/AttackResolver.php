<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\EatResult;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Predation;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use InvalidArgumentException;

/**
 * Runs an attack through the defenses (docs/spec/03-traits.md, attack pipeline step 3).
 * The pending attack lives on the Board, so it survives between requests.
 * Forced defenses come first, in DefenseOrder. While one can be used, it is the only option.
 * Then the owner may use the optional ones in any order, or none. The resolver knows no trait:
 * it acts on DefenseResult only.
 */
final class AttackResolver
{
    /** @var array<string, DefenseRule> trait id => rule */
    private array $rules = [];

    /** @param list<DefenseRule> $rules */
    public function __construct(
        private readonly Predation $predation,
        array $rules,
        private readonly DefenseOrder $order,
    ) {
        foreach ($rules as $rule) {
            $this->rules[$rule->traitId()] = $rule;
        }
        foreach ($order->all() as $traitId) {
            if (!isset($this->rules[$traitId])) {
                throw new InvalidArgumentException("No defense rule for $traitId");
            }
        }
    }

    /** Steps 1 and 2: checks the attack, uses the Carnivorous, and makes the attack pending. */
    public function begin(Board $board, int $attackerId, int $targetId): void
    {
        $this->predation->begin($board, $attackerId, $targetId);
        $board->attack = new PendingAttack($attackerId, $targetId);
    }

    /** @return list<DefenseOption> what the defender can use now. Empty: the target is eaten. */
    public function options(Board $board): array
    {
        $attack = $this->pending($board);
        foreach ($this->order->forced as $traitId) {
            $option = $this->option($board, $attack, $traitId, true);
            if ($option !== null) {
                return [$option];
            }
        }
        $out = [];
        foreach ($this->order->optional as $traitId) {
            $option = $this->option($board, $attack, $traitId, false);
            if ($option !== null) {
                $out[] = $option;
            }
        }

        return $out;
    }

    /** The defender has to use a forced defense, so they may not decline. */
    public function mustDefend(Board $board): bool
    {
        $options = $this->options($board);

        return $options !== [] && $options[0]->forced;
    }

    public function defenderId(Board $board): int
    {
        return $board->animal($this->pending($board)->targetId)->ownerId;
    }

    public function defend(Board $board, string $traitId, int $choice): DefenseApplied
    {
        $attack = $this->pending($board);
        $option = null;
        foreach ($this->options($board) as $candidate) {
            if ($candidate->traitId === $traitId) {
                $option = $candidate;
                break;
            }
        }
        if ($option === null || !in_array($choice, $option->choices, true)) {
            throw new RuleViolation(RuleViolation::DEFENSE_NOT_ALLOWED);
        }

        $target = $board->animal($attack->targetId);
        $attacker = $board->animal($attack->attackerId);
        $traitsBefore = [];
        foreach ($target->traits() as $trait) {
            $traitsBefore[$trait->cardId] = $trait;
        }
        $result = $this->rules[$traitId]->apply($board, $attack, $choice);

        $gained = $fat = $lost = 0;
        if ($result->outcome->endsAttack()) {
            [$gained, $fat, $lost] = Predation::reward($attacker, $result->reward);
            $board->attack = null;
        } elseif ($result->outcome === DefenseOutcome::Redirected) {
            $board->attack = $attack->redirectTo((int) $result->newTargetId);
        } else {
            $board->attack = $attack->withTried($traitId);
        }

        // The defense card may be gone (Tail Loss can drop itself).
        $card = $option->cardId === $result->droppedCardId ? null : $traitsBefore[$option->cardId];
        $dropped = $result->droppedCardId === null ? null : $traitsBefore[$result->droppedCardId] ?? null;

        return new DefenseApplied(
            traitId: $traitId,
            cardId: $option->cardId,
            cardUsed: $card !== null && $card->used,
            animalId: $target->id,
            ownerId: $target->ownerId,
            foodNeed: $target->foodNeed(),
            attackerId: $attacker->id,
            attackerOwnerId: $attacker->ownerId,
            result: $result,
            blueGained: $gained,
            fatGained: $fat,
            blueLost: $lost,
            droppedTraitId: $dropped?->traitId,
        );
    }

    /** Steps 4 and 5: no defense is left or used, so the current target is eaten. */
    public function eat(Board $board): EatResult
    {
        $attack = $this->pending($board);
        $board->attack = null;

        return $this->predation->eat($board, $attack->attackerId, $attack->targetId);
    }

    private function option(Board $board, PendingAttack $attack, string $traitId, bool $forced): ?DefenseOption
    {
        $card = $board->animal($attack->targetId)->trait($traitId);
        if ($card === null) {
            return null;
        }
        $rule = $this->rules[$traitId];
        $choices = $rule->choices($board, $attack);

        return $choices === [] ? null : new DefenseOption($traitId, $card->cardId, $forced, $rule->choiceKind(), $choices);
    }

    private function pending(Board $board): PendingAttack
    {
        if ($board->attack === null) {
            throw new RuleViolation(RuleViolation::NO_ATTACK);
        }

        return $board->attack;
    }
}
