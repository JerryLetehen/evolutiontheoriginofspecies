<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\Dice;
use InvalidArgumentException;

/** @see docs/spec/02-game-loop.md */
final class FoodBankRule
{
    /** @var array<int, array{int, int}> */
    private const TABLE = [
        2 => [1, 2],
        3 => [2, 0],
        4 => [2, 2],
        5 => [3, 2],
        6 => [3, 4],
        7 => [4, 2],
        8 => [4, 4],
    ];

    public function roll(int $playerCount, Dice $dice): FoodBankRoll
    {
        if (!isset(self::TABLE[$playerCount])) {
            throw new InvalidArgumentException("No food bank rule for $playerCount players");
        }
        [$diceCount, $bonus] = self::TABLE[$playerCount];
        $rolled = [];
        for ($i = 0; $i < $diceCount; $i++) {
            $rolled[] = $dice->roll();
        }

        return new FoodBankRoll($rolled, $bonus);
    }
}
