<?php

declare(strict_types=1);

namespace Tests\Domain;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AnimalsOnBoardTest extends TestCase
{
    public function testAnAnimalNeedsOneFoodAndBothColorsCount(): void
    {
        $animal = new Animal(5, 11, 1);
        self::assertFalse($animal->isFed());

        $animal->addRed();
        self::assertTrue($animal->isFed());

        self::assertTrue((new Animal(6, 11, 2, blue: 1))->isFed(), 'blue tokens feed too');
    }

    public function testClearFoodRemovesAllTokens(): void
    {
        $animal = new Animal(5, 11, 1, red: 1, blue: 2);

        $animal->clearFood();

        self::assertSame(0, $animal->food());
    }

    public function testNewAnimalsGoToTheEndOfTheOwnersRow(): void
    {
        $board = new Board([11, 22]);

        $board->addAnimal(40, 11);
        $board->addAnimal(41, 22);
        $board->addAnimal(42, 11);

        $own = array_map(static fn (Animal $a): array => [$a->id, $a->position()], $board->animalsOf(11));
        self::assertSame([[40, 1], [42, 2]], $own);
        self::assertSame(1, $board->animal(41)->position());
    }

    public function testAnAnimalCanBePlacedBetweenOthers(): void
    {
        $board = new Board([11]);
        $board->addAnimal(40, 11);
        $board->addAnimal(41, 11);

        $board->addAnimal(42, 11, position: 2);
        $board->addAnimal(43, 11, position: 1);

        $row = array_map(static fn (Animal $a): array => [$a->id, $a->position()], $board->animalsOf(11));
        self::assertSame([[43, 1], [40, 2], [42, 3], [41, 4]], $row);
    }

    public function testAPlaceOutsideTheRowIsRejected(): void
    {
        $board = new Board([11]);
        $board->addAnimal(40, 11);

        $this->expectException(InvalidArgumentException::class);
        $board->addAnimal(41, 11, position: 3);
    }

    public function testARemovedAnimalClosesTheGapInTheRow(): void
    {
        $board = new Board([11]);
        $board->addAnimal(40, 11);
        $board->addAnimal(41, 11);
        $board->addAnimal(42, 11);

        $board->removeAnimal(41);
        $board->addAnimal(43, 11, position: 3);

        $row = array_map(static fn (Animal $a): array => [$a->id, $a->position()], $board->animalsOf(11));
        self::assertSame([[40, 1], [42, 2], [43, 3]], $row, 'the new animal goes after 42, not between');
    }

    public function testAGapFromAnOldSaveIsHandledByOrder(): void
    {
        // Rows saved before gaps were closed can still have them, for example places 1 and 3.
        $board = new Board([11], animals: [new Animal(40, 11, 1), new Animal(42, 11, 3)]);

        $board->addAnimal(43, 11, position: 3);

        $row = array_map(static fn (Animal $a): int => $a->id, $board->animalsOf(11));
        self::assertSame([40, 42, 43], $row);
    }

    public function testRemovedAnimalLeavesTheBoard(): void
    {
        $board = new Board([11]);
        $board->addAnimal(40, 11);

        $board->removeAnimal(40);

        self::assertFalse($board->hasAnimal(40));
        self::assertSame([], $board->animals());
    }

    public function testTheSameCardCannotBecomeTwoAnimals(): void
    {
        $board = new Board([11]);
        $board->addAnimal(40, 11);

        $this->expectException(InvalidArgumentException::class);
        $board->addAnimal(40, 11);
    }

    public function testPlayersFromFirstStartAtTheFirstPlayer(): void
    {
        $board = new Board([11, 22, 33], firstPlayerId: 33);

        self::assertSame([33, 11, 22], $board->playersFromFirst());
    }

    public function testACloneDoesNotShareAnimals(): void
    {
        $board = new Board([11]);
        $board->addAnimal(40, 11);

        $copy = clone $board;
        $copy->animal(40)->addRed();

        self::assertSame(0, $board->animal(40)->food());
    }
}
