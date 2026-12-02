<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Target;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Symbiosis;

/**
 * Symbiosis: the protected animal (animalB of the link) cannot be attacked while its symbiont lives.
 * The link is removed when the symbiont dies, so a link on the table means the symbiont lives.
 * Mimicry uses the same check, so it cannot redirect to a protected animal.
 */
final class SymbiosisTarget implements TargetRule
{
    public function allows(Board $board, Animal $attacker, Animal $target): bool
    {
        foreach ($board->linksOf($target->id) as $link) {
            if ($link->traitId === Symbiosis::ID && $link->animalB === $target->id) {
                return false;
            }
        }

        return true;
    }
}
