<?php

declare(strict_types=1);

namespace Tests\Domain;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\DeckSize;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FoodBankRule;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\FixedDice;

final class FoodBankRuleTest extends TestCase
{
    /** @return array<string, array{int, list<int>, int}> players, dice rolled, expected bank size */
    public static function banks(): array
    {
        return [
            '2 players: 1 die + 2' => [2, [4], 6],
            '3 players: 2 dice' => [3, [4, 5], 9],
            '4 players: 2 dice + 2' => [4, [1, 1], 4],
            '5 players: 3 dice + 2' => [5, [6, 6, 6], 20],
            '6 players: 3 dice + 4' => [6, [1, 2, 3], 10],
            '7 players: 4 dice + 2' => [7, [1, 1, 1, 1], 6],
            '8 players: 4 dice + 4' => [8, [6, 6, 6, 6], 28],
        ];
    }

    /** @param list<int> $rolls */
    #[DataProvider('banks')]
    public function testBankSizeByPlayerCount(int $players, array $rolls, int $expected): void
    {
        $roll = (new FoodBankRule())->roll($players, new FixedDice($rolls));

        self::assertSame($rolls, $roll->dice);
        self::assertSame($expected, $roll->size());
    }

    public function testRollsOnlyAsManyDiceAsTheRuleNeeds(): void
    {
        // FixedDice fails if the rule rolls a second die for 2 players.
        $roll = (new FoodBankRule())->roll(2, new FixedDice([3]));

        self::assertSame(5, $roll->size());
    }

    public function testUnsupportedPlayerCountIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new FoodBankRule())->roll(9, new FixedDice([1]));
    }

    public function testDeckHasOneSetUpToFourPlayersAndTwoSetsFromFive(): void
    {
        self::assertSame(84, DeckSize::forPlayers(2));
        self::assertSame(84, DeckSize::forPlayers(4));
        self::assertSame(168, DeckSize::forPlayers(5));
        self::assertSame(168, DeckSize::forPlayers(8));
    }
}
