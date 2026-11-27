<?php

declare(strict_types=1);

namespace Tests\Application;

use Bga\Games\EvolutionTheOriginofSpecies\Application\Snapshot\BoardSnapshot;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\NextActor;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\PassPlayer;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\RollFoodBank;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\StartTurn;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FoodBankRule;
use PHPUnit\Framework\TestCase;
use Tests\Support\FixedDice;
use Tests\Support\InMemoryBoardRepository;
use Tests\Support\RecordingEventBus;

/** One whole turn of the slice 0 loop: turn start, development, food bank, feeding. */
final class TurnFlowTest extends TestCase
{
    public function testAWholeTurnWhereEveryonePasses(): void
    {
        $repo = new InMemoryBoardRepository(new Board([11, 22, 33], firstPlayerId: 22));
        $bus = new RecordingEventBus();

        (new StartTurn($repo, $bus))->run();

        // Development: 22, 33, 11 act in this order, then nobody is left.
        $next = new NextActor($repo);
        $pass = new PassPlayer($repo, $bus);
        $order = [];
        while (($player = $next->run()) !== null) {
            $order[] = $player;
            $pass->run($player, Phase::Development);
        }
        self::assertSame([22, 33, 11], $order);

        // Food bank: 3 players roll 2 dice, no bonus. The feeding phase starts again with 22.
        (new RollFoodBank($repo, $bus, new FixedDice([4, 6]), new FoodBankRule()))->run();
        self::assertSame(10, $repo->load()->foodBank);
        self::assertSame([], $repo->load()->passedPlayers());
        self::assertSame(22, $next->run());

        self::assertSame(
            ['turn_started', 'player_passed', 'player_passed', 'player_passed', 'food_bank_rolled'],
            $bus->names()
        );
    }

    public function testSecondTurnMovesTheFirstPlayerClockwise(): void
    {
        $repo = new InMemoryBoardRepository(new Board([11, 22, 33], firstPlayerId: 22));
        $start = new StartTurn($repo, new RecordingEventBus());

        $start->run();
        $start->run();

        self::assertSame(2, $repo->load()->turnNo);
        self::assertSame(33, $repo->load()->firstPlayerId);
    }

    public function testSnapshotShowsWhatTheClientNeeds(): void
    {
        $board = new Board([11, 22], firstPlayerId: 11, turnNo: 3, foodBank: 7);
        $board->pass(22);

        self::assertSame(
            ['turnNo' => 3, 'firstPlayerId' => 11, 'foodBank' => 7, 'passed' => [22]],
            BoardSnapshot::of($board)
        );
    }
}
