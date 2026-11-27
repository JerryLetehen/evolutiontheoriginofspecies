<?php

declare(strict_types=1);

namespace Tests\Support;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\Dice;
use LogicException;

/** Returns the given rolls in order. Fails the test if the code rolls more often than expected. */
final class FixedDice implements Dice
{
    /** @param list<int> $rolls */
    public function __construct(private array $rolls)
    {
    }

    public function roll(): int
    {
        if ($this->rolls === []) {
            throw new LogicException('The code rolled more dice than the test expected');
        }

        return array_shift($this->rolls);
    }
}
