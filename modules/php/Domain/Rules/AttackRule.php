<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * Who may attack whom (docs/spec/03-traits.md, attack pipeline steps 1 and 2).
 * The attacker has an unused Carnivorous and can still take food: not FED, or an empty Fat Tissue.
 * Any other animal is a target, own animals included. Target rules (Camouflage, ...) come in slice 4.
 */
final class AttackRule
{
    public const CARNIVOROUS = 'carnivorous';

    public function canAttack(Animal $attacker): bool
    {
        $carnivorous = $attacker->trait(self::CARNIVOROUS);

        return $carnivorous !== null && !$carnivorous->used && $attacker->canReceive();
    }

    /** @return list<int> animal ids the attacker may attack */
    public function targets(Board $board, Animal $attacker): array
    {
        if (!$this->canAttack($attacker)) {
            return [];
        }
        $ids = [];
        foreach ($board->animals() as $animal) {
            if ($animal->id !== $attacker->id) {
                $ids[] = $animal->id;
            }
        }

        return $ids;
    }
}
