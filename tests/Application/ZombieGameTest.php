<?php

declare(strict_types=1);

namespace Tests\Application;

use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\TurnStep;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\ZombieMove;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\DeckBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryCardZones;
use Tests\Support\TestGame;

/**
 * Every player is a zombie, from setup to the final score. Each move goes through the same path as the
 * BGA states' zombie() methods (ZombieMoves, Defend::zombie, ShareFood::zombie), so a zombie that picks
 * an illegal move, or a state where it gets stuck, fails here. Several seeds per player count.
 */
final class ZombieGameTest extends TestCase
{
    private const MAX_TURNS = 100;
    private const MAX_MOVES = 20000;

    /** @return array<string, array{int, int}> */
    public static function games(): array
    {
        $out = [];
        foreach ([2, 3, 4, 5, 6, 8] as $players) {
            foreach ([1, 2, 3] as $seed) {
                $out["$players players, seed $seed"] = [$players, $seed];
            }
        }

        return $out;
    }

    #[DataProvider('games')]
    public function testZombiesPlayAWholeGame(int $playerCount, int $seed): void
    {
        $players = range(101, 100 + $playerCount);
        $cards = $this->deck($playerCount, $seed);
        $cards->dealStart($players, 6);
        mt_srand($seed);
        $dice = array_map(static fn (): int => mt_rand(1, 6), range(1, 4 * self::MAX_TURNS + 2000));
        $game = new TestGame(new Board($players), $cards, array_slice($dice, 0, 4 * self::MAX_TURNS), array_slice($dice, 4 * self::MAX_TURNS));

        $moves = 0;
        $turns = 0;
        do {
            $turns++;
            $game->startTurn->run();
            while (($player = $game->nextActor->run(Phase::Development)) !== null) {
                $move = $game->zombieMoves->development($player);
                $move->kind === ZombieMove::ANIMAL
                    ? $game->playAnimal->run($player, $move->a)
                    : $game->passDevelopment->run($player);
                self::assertLessThan(self::MAX_MOVES, ++$moves);
            }
            $game->rollFoodBank->run();
            while (($player = $game->nextActor->run(Phase::Feeding)) !== null) {
                $this->feedingTurn($game, $player);
                self::assertLessThan(self::MAX_MOVES, ++$moves);
            }
            $gameOver = $game->runExtinction->run();
            if (!$gameOver) {
                $game->dealCards->run();
            }
        } while (!$gameOver && $turns < self::MAX_TURNS);

        self::assertTrue($gameOver, 'the game ended');
        $game->finalScore->run();
        self::assertCount($playerCount, $game->scores->scores);
    }

    private function feedingTurn(TestGame $game, int $player): void
    {
        $move = $game->zombieMoves->feeding($player);
        if ($move->kind === ZombieMove::ATTACK) {
            $defender = $game->attack->run($player, $move->a, $move->b);
            while ($defender !== null) {
                $defender = $game->defend->zombie($defender);
            }
            while (($picker = $game->shareFood->picker()) !== null) {
                $game->shareFood->zombie($picker);
            }
        } elseif ($move->kind === ZombieMove::TAKE_FOOD) {
            $step = $game->takeFood->run($player, $move->a) ? TurnStep::SharePick : TurnStep::Done;
            while ($step === TurnStep::SharePick) {
                $step = $game->shareFood->zombie($player);
            }
        } else {
            $game->passFeeding->endTurn($player);
        }
        self::assertNull($game->board()->attack);
        self::assertNull($game->board()->share);
    }

    private function deck(int $playerCount, int $seed): InMemoryCardZones
    {
        $types = [];
        foreach ((new DeckBuilder(BaseGame::catalog()))->build($playerCount) as $type => $count) {
            array_push($types, ...array_fill(0, $count, $type));
        }
        mt_srand(9000 + 10 * $playerCount + $seed);
        shuffle($types);
        $cards = new InMemoryCardZones(range(1, count($types)));
        foreach ($types as $i => $type) {
            $cards->types[$i + 1] = $type;
        }

        return $cards;
    }
}
