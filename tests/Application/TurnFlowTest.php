<?php

declare(strict_types=1);

namespace Tests\Application;

use Bga\Games\EvolutionTheOriginofSpecies\Application\Snapshot\BoardSnapshot;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryCardZones;
use Tests\Support\TestGame;

/** Slice 1 rules driven through the use cases, with in-memory fakes. */
final class TurnFlowTest extends TestCase
{
    private function twoPlayerGame(int $deck = 20, array $dice = []): TestGame
    {
        $cards = InMemoryCardZones::withDeck($deck);
        $cards->dealStart([11, 22], 6);

        return new TestGame(new Board([11, 22], firstPlayerId: 11), $cards, $dice);
    }

    public function testPlayingAnAnimalMovesTheCardFromTheHandToTheTable(): void
    {
        $game = $this->twoPlayerGame();
        $card = $game->cards->hand(11)[0];

        $game->playAnimal->run(11, $card);

        self::assertNotContains($card, $game->cards->hand(11));
        self::assertTrue($game->board()->hasAnimal($card));
        self::assertSame(11, $game->board()->animal($card)->ownerId);
        self::assertSame(['animal_played'], $game->events->names());
    }

    public function testANewAnimalGoesToTheRightOfTheLastOne(): void
    {
        $game = $this->twoPlayerGame();
        [$a, $b, $c] = array_slice($game->cards->hand(11), 0, 3);
        $game->playAnimal->run(11, $a);
        $game->playAnimal->run(11, $b);

        $game->playAnimal->run(11, $c);

        $row = array_map(static fn (Animal $x): int => $x->id, $game->board()->animalsOf(11));
        self::assertSame([$a, $b, $c], $row);
        self::assertSame(3, $game->events->events[2]->data()['position']);
    }

    public function testACardFromAnotherHandCannotBePlayed(): void
    {
        $game = $this->twoPlayerGame();

        $this->expectExceptionObject(new RuleViolation(RuleViolation::CARD_NOT_IN_HAND));
        $game->playAnimal->run(11, $game->cards->hand(22)[0]);
    }

    public function testAPlayerWithNoAnimalsMustPlayACardBeforePassing(): void
    {
        $game = $this->twoPlayerGame();

        self::assertTrue($game->passDevelopment->mustPlay(11));
        try {
            $game->passDevelopment->run(11);
            self::fail('passing must be refused');
        } catch (RuleViolation $e) {
            self::assertSame(RuleViolation::MUST_PLAY_CARD, $e->reason);
        }

        $game->playAnimal->run(11, $game->cards->hand(11)[0]);

        self::assertFalse($game->passDevelopment->mustPlay(11));
        $game->passDevelopment->run(11);
        self::assertTrue($game->board()->hasPassed(11));
    }

    public function testAPlayerWithNoAnimalsAndNoCardsIsNotForcedToPlay(): void
    {
        $game = new TestGame(new Board([11]), new InMemoryCardZones([]));

        self::assertFalse($game->passDevelopment->mustPlay(11));
    }

    public function testAPlayerWithAnAnimalMayPassWithCardsInHand(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [7, 8];
        $game = new TestGame(new Board([11], animals: [new Animal(5, 11, 1)]), $cards);

        $game->passDevelopment->run(11);

        self::assertTrue($game->board()->hasPassed(11));
    }

    public function testDevelopmentPassesAPlayerWithNoCardsAutomatically(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[22] = [7];
        $game = new TestGame(new Board([11, 22], firstPlayerId: 11), $cards);
        $game->startTurn->run();

        self::assertSame(22, $game->nextActor->run(Phase::Development), '11 has no cards and is skipped');
        self::assertTrue($game->board()->hasPassed(11));
        self::assertSame(['turn_started', 'player_passed'], $game->events->names());
        self::assertTrue($game->events->events[1]->data()['auto']);
    }

    public function testFeedingTakesARedTokenFromTheBank(): void
    {
        $game = new TestGame(
            new Board([11], foodBank: 2, animals: [new Animal(5, 11, 1)]),
            new InMemoryCardZones([])
        );

        $game->takeFood->run(11, 5);

        self::assertSame(1, $game->board()->foodBank);
        self::assertSame(1, $game->board()->animal(5)->red());
    }

    public function testAFedAnimalCannotTakeMoreFood(): void
    {
        $game = new TestGame(
            new Board([11], foodBank: 2, animals: [new Animal(5, 11, 1, red: 1)]),
            new InMemoryCardZones([])
        );

        $this->expectExceptionObject(new RuleViolation(RuleViolation::ANIMAL_CANNOT_EAT));
        $game->takeFood->run(11, 5);
    }

    public function testAPlayerWithAHungryAnimalCannotPassInFeeding(): void
    {
        $game = new TestGame(
            new Board([11], foodBank: 1, animals: [new Animal(5, 11, 1)]),
            new InMemoryCardZones([])
        );

        $this->expectExceptionObject(new RuleViolation(RuleViolation::MUST_TAKE_FOOD));
        $game->takeFood->assertMayPass(11);
    }

    public function testFeedingGoesInRoundsAndSkipsPlayersWhoCannotEat(): void
    {
        $game = new TestGame(
            new Board([11, 22], firstPlayerId: 11, foodBank: 5, animals: [
                new Animal(1, 11, 1),
                new Animal(2, 11, 2),
                new Animal(3, 22, 1),
            ]),
            new InMemoryCardZones([])
        );
        $board = $game->board();
        $board->beginPhase();
        $game->boards->save($board);

        $order = [];
        while (($player = $game->nextActor->run(Phase::Feeding)) !== null) {
            $order[] = $player;
            $game->takeFood->run($player, $game->takeFood->options($player)[0]);
        }

        self::assertSame([11, 22, 11], $order, 'one token per player per round');
        self::assertSame(2, $game->board()->foodBank);
        foreach ($game->board()->animals() as $animal) {
            self::assertTrue($animal->isFed());
        }
    }

    public function testExtinctionKillsUnfedAnimalsAndDiscardsTheirCards(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->animals = [11 => [1, 2]];
        $game = new TestGame(
            new Board([11], foodBank: 3, animals: [new Animal(1, 11, 1, red: 1), new Animal(2, 11, 2)]),
            $cards
        );

        $lastTurn = $game->runExtinction->run();

        self::assertFalse($lastTurn);
        self::assertFalse($game->board()->hasAnimal(2));
        self::assertTrue($game->board()->hasAnimal(1));
        self::assertSame(1, $cards->discardCount(11));
        self::assertSame(0, $game->board()->foodBank, 'leftover food is removed');
    }

    public function testExtinctionIsOneEventWithEveryAnimalThatDied(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->animals = [11 => [1, 2], 22 => [3]];
        $game = new TestGame(
            new Board([11, 22], foodBank: 3, animals: [new Animal(1, 11, 1), new Animal(2, 11, 2), new Animal(3, 22, 1)]),
            $cards
        );

        $game->runExtinction->run();

        $names = $game->events->names();
        self::assertSame(['animal_died', 'animal_died', 'animal_died', 'extinction'], array_slice($names, -4));
        $extinction = $game->events->events[array_key_last($game->events->events)];
        self::assertSame(
            [[11, 1], [11, 2], [22, 3]],
            array_map(static fn (array $a): array => [$a['owner_id'], $a['animal_id']], $extinction->data()['animals']),
        );
    }

    public function testNoDeathsMeansNoExtinctionEvent(): void
    {
        $cards = new InMemoryCardZones([]);
        $game = new TestGame(new Board([11], foodBank: 3, animals: [new Animal(1, 11, 1, red: 1)]), $cards);

        $game->runExtinction->run();

        self::assertNotContains('extinction', $game->events->names());
    }

    public function testDealingGoesOneCardAtATimeAndClearsFood(): void
    {
        $cards = new InMemoryCardZones([100, 101, 102, 103, 104]);
        $cards->hands = [11 => [1], 22 => [2]];
        $game = new TestGame(
            new Board([11, 22], firstPlayerId: 22, animals: [new Animal(9, 11, 1, red: 1)]),
            $cards
        );

        $game->dealCards->run();

        // 22 is first: draws 1 (no animals, has a hand). 11 draws 2 (1 + 1 animal).
        self::assertSame([2, 100], $cards->hand(22));
        self::assertSame([1, 101, 102], $cards->hand(11));
        self::assertSame(0, $game->board()->animal(9)->food());
        self::assertFalse($game->board()->lastTurn);
    }

    public function testAnEmptyDeckAfterDealingStartsTheLastTurn(): void
    {
        $cards = new InMemoryCardZones([100, 101]);
        $cards->hands = [11 => [1], 22 => [2]];
        $game = new TestGame(new Board([11, 22], firstPlayerId: 11, turnNo: 4), $cards);

        $game->dealCards->run();

        self::assertTrue($game->board()->lastTurn);
        self::assertSame(['cards_dealt', 'cards_dealt', 'last_turn_started'], $game->events->names());
        self::assertSame(5, $game->events->events[2]->data()['turn_no']);
    }

    public function testPlayersGetFewerCardsWhenTheDeckRunsOut(): void
    {
        $cards = new InMemoryCardZones([100]);
        $game = new TestGame(new Board([11, 22], firstPlayerId: 11), $cards);

        $game->dealCards->run();

        self::assertSame([100], $cards->hand(11));
        self::assertSame([], $cards->hand(22));
    }

    public function testFinalScoreUsesAnimalsAndTheDiscardPileAsTieBreaker(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->discards = [11 => [7, 8], 22 => [9]];
        $game = new TestGame(new Board([11, 22], animals: [new Animal(1, 11, 1), new Animal(2, 22, 1)]), $cards);

        $game->finalScore->run();

        self::assertSame([11 => [2, 2], 22 => [2, 1]], $game->scores->scores);
    }

    public function testSnapshotShowsThePublicBoard(): void
    {
        $board = new Board([11, 22], firstPlayerId: 11, turnNo: 3, foodBank: 7, animals: [new Animal(5, 22, 1, red: 1)]);
        $board->pass(22);

        self::assertSame(
            [
                'turnNo' => 3,
                'firstPlayerId' => 11,
                'foodBank' => 7,
                'passed' => [22],
                'lastTurn' => false,
                'animals' => [['id' => 5, 'ownerId' => 22, 'position' => 1, 'red' => 1, 'blue' => 0, 'foodNeed' => 1, 'fedByTrait' => false, 'traits' => []]],
                'poisoned' => [],
                'links' => [],
            ],
            BoardSnapshot::of($board)
        );
    }
}
