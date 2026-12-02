<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\TargetRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Carnivorous;

/**
 * Who may attack whom (docs/spec/03-traits.md, attack pipeline steps 1 and 2).
 * The attacker has an unused Carnivorous and can still take food: not FED or an empty Fat Tissue, and no
 * food gate blocks it (a Symbiosis-protected animal waits for its symbiont).
 * A target is any other animal, own animals included, that every target rule allows
 * (Camouflage, Swimming, High Body Weight, Burrowing, ...).
 */
final class AttackRule
{
    /** @var list<TargetRule> */
    private array $targetRules;

    /** @param list<TargetRule>|null $targetRules null = the base game rules */
    public function __construct(
        ?array $targetRules = null,
        private readonly FoodGate $gate = new FoodGate(),
    ) {
        $this->targetRules = $targetRules ?? BaseGame::targetRules();
    }

    public function canAttack(Board $board, Animal $attacker): bool
    {
        $carnivorous = $attacker->trait(Carnivorous::ID);

        return $carnivorous !== null && !$carnivorous->used && $this->gate->canReceive($board, $attacker);
    }

    /** @return list<int> animal ids the attacker may attack */
    public function targets(Board $board, Animal $attacker): array
    {
        if (!$this->canAttack($board, $attacker)) {
            return [];
        }
        $ids = [];
        foreach ($board->animals() as $animal) {
            if ($animal->id !== $attacker->id && $this->targetAllowed($board, $attacker, $animal)) {
                $ids[] = $animal->id;
            }
        }

        return $ids;
    }

    /** Step 2 of the attack pipeline. Also used later by Mimicry to find a legal new target. */
    public function targetAllowed(Board $board, Animal $attacker, Animal $target): bool
    {
        foreach ($this->targetRules as $rule) {
            if (!$rule->allows($board, $attacker, $target)) {
                return false;
            }
        }

        return true;
    }
}
