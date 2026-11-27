<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\Dice;

/**
 * Running: roll one die. 4, 5 or 6: the animal escapes. Once per attack on this animal.
 * The attacker cannot attack again this turn: the attack already used its Carnivorous (03-traits.md).
 */
final class Running implements DefenseRule
{
    public const ID = 'running';
    public const ESCAPE_FROM = 4;

    public function __construct(
        private readonly Dice $dice,
    ) {
    }

    public function traitId(): string
    {
        return self::ID;
    }

    public function choiceKind(): ChoiceKind
    {
        return ChoiceKind::None;
    }

    public function choices(Board $board, PendingAttack $attack): array
    {
        $target = $board->animal($attack->targetId);

        return $target->has(self::ID) && !$attack->hasTried(self::ID) ? [0] : [];
    }

    public function apply(Board $board, PendingAttack $attack, int $choice): DefenseResult
    {
        $roll = $this->dice->roll();

        return $roll >= self::ESCAPE_FROM ? DefenseResult::escaped($roll) : DefenseResult::failed($roll);
    }
}
