<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target\TargetRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Carnivorous;

/** @see docs/spec/03-traits.md */
final class AttackRule
{
    /** @var list<TargetRule> */
    private array $targetRules;

    /** @param list<TargetRule>|null $targetRules */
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

    /** @return list<int> */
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
