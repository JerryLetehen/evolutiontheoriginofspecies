<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Port;

interface Dice
{
    /** Rolls one six-sided die. Returns 1 to 6. */
    public function roll(): int;
}
