<?php

declare(strict_types=1);

namespace Tests\Domain;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\DrawRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\ExtinctionRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Scoring;
use PHPUnit\Framework\TestCase;

final class RulesTest extends TestCase
{
    public function testOnlyUnfedAnimalsOfThePlayerCanTakeFood(): void
    {
        $board = new Board([11, 22], foodBank: 3, animals: [
            new Animal(1, 11, 1),
            new Animal(2, 11, 2, red: 1),
            new Animal(3, 22, 1),
        ]);

        self::assertSame([1], (new FeedingOptions())->takeFood($board, 11));
        self::assertSame([3], (new FeedingOptions())->takeFood($board, 22));
    }

    public function testNoFoodCanBeTakenFromAnEmptyBank(): void
    {
        $board = new Board([11], foodBank: 0, animals: [new Animal(1, 11, 1)]);

        self::assertSame([], (new FeedingOptions())->takeFood($board, 11));
        self::assertFalse((new FeedingOptions())->hasForcedAction($board, 11));
    }

    public function testAHungryAnimalAndFoodInTheBankForceTheTake(): void
    {
        $board = new Board([11], foodBank: 1, animals: [new Animal(1, 11, 1)]);

        self::assertTrue((new FeedingOptions())->hasForcedAction($board, 11));
    }

    public function testUnfedAnimalsDieAndFedOnesSurvive(): void
    {
        $board = new Board([11, 22], animals: [
            new Animal(1, 11, 1, red: 1),
            new Animal(2, 11, 2),
            new Animal(3, 22, 1, blue: 1),
        ]);

        $doomed = array_map(static fn (Animal $a): int => $a->id, (new ExtinctionRule())->doomed($board));

        self::assertSame([2], $doomed);
    }

    public function testDrawOnePlusSurvivingAnimalsStartingWithTheFirstPlayer(): void
    {
        $board = new Board([11, 22, 33], firstPlayerId: 22, animals: [
            new Animal(1, 11, 1),
            new Animal(2, 11, 2),
            new Animal(3, 22, 1),
        ]);

        $draw = (new DrawRule())->cardsToDraw($board, [11 => 0, 22 => 3, 33 => 2]);

        self::assertSame([22 => 2, 33 => 1, 11 => 3], $draw);
    }

    public function testNoAnimalsAndNoCardsMeansSixNewCards(): void
    {
        $board = new Board([11, 22]);

        $draw = (new DrawRule())->cardsToDraw($board, [11 => 0, 22 => 1]);

        self::assertSame([11 => 6, 22 => 1], $draw);
    }

    public function testTwoPointsPerSurvivingAnimal(): void
    {
        $board = new Board([11, 22, 33], animals: [
            new Animal(1, 11, 1),
            new Animal(2, 11, 2),
            new Animal(3, 22, 1),
        ]);

        self::assertSame([11 => 4, 22 => 2, 33 => 0], (new Scoring())->score($board));
    }
}
