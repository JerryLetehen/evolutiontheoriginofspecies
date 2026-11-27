<?php

declare(strict_types=1);

namespace Tests\Domain;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BoardTest extends TestCase
{
    public function testFirstPlayerStaysInTurnOneAndMovesClockwiseAfterwards(): void
    {
        $board = new Board([11, 22, 33], firstPlayerId: 22);

        $board->startTurn();
        self::assertSame(22, $board->firstPlayerId);

        $board->startTurn();
        self::assertSame(33, $board->firstPlayerId);

        $board->startTurn();
        self::assertSame(11, $board->firstPlayerId, 'wraps around the table');
    }

    public function testPhaseStartsWithTheFirstPlayerAndGoesClockwise(): void
    {
        $board = new Board([11, 22, 33], firstPlayerId: 22);
        $board->startTurn();
        $board->beginPhase();

        self::assertSame(22, $board->nextActor());
        self::assertSame(33, $board->nextActor());
        self::assertSame(11, $board->nextActor());
        self::assertSame(22, $board->nextActor());
    }

    public function testPlayersWhoPassedAreSkipped(): void
    {
        $board = new Board([11, 22, 33], firstPlayerId: 11);
        $board->startTurn();
        $board->beginPhase();
        $board->pass(22);

        self::assertSame(11, $board->nextActor());
        self::assertSame(33, $board->nextActor(), '22 is skipped');
        self::assertSame(11, $board->nextActor());
    }

    public function testNoActorWhenEveryonePassed(): void
    {
        $board = new Board([11, 22], firstPlayerId: 11);
        $board->startTurn();
        $board->beginPhase();
        $board->pass(11);
        $board->pass(22);

        self::assertTrue($board->everyonePassed());
        self::assertNull($board->nextActor());
    }

    public function testBeginPhaseClearsPasses(): void
    {
        $board = new Board([11, 22], firstPlayerId: 11);
        $board->pass(11);

        $board->beginPhase();

        self::assertSame([], $board->passedPlayers());
    }

    public function testUnknownPlayersAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Board([11, 22]))->pass(99);
    }

    public function testUnknownFirstPlayerIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Board([11, 22], firstPlayerId: 99);
    }
}
