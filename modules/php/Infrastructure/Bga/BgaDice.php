<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\Dice;

final class BgaDice implements Dice
{
    public function roll(): int
    {
        return bga_rand(1, 6);
    }
}
