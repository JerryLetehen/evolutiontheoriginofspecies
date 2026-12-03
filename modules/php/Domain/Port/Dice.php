<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Port;

interface Dice
{
    public function roll(): int;
}
