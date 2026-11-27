<?php

declare(strict_types=1);

namespace Tests\Application;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\DeckSize;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryCardZones;
use Tests\Support\TestGame;

/**
 * Plays whole slice 1 games through the use cases, the same way the BGA states call them.
 * Every player plays at most 2 animals per turn, then passes. Food goes to the first hungry animal.
 */
final class FullGameTest extends TestCase
{
    private const MAX_TURNS = 100;

    /** @return array<string, array{int}> */
    public static function playerCounts(): array
    {
        return ['2 players' => [2], '4 players' => [4], '5 players' => [5], '8 players' => [8]];
    }

    #[DataProvider('playerCounts')]
    public function testAGameRunsFromSetupToFinalScore(int $playerCount): void
    {
        $players = range(101, 100 + $playerCount);
        $cards = InMemoryCardZones::withDeck(DeckSize::forPlayers($playerCount));
        $cards->dealStart($players, 6);
        $game = new TestGame(new Board($players), $cards, array_fill(0, 4 * self::MAX_TURNS, 3));

        $turns = 0;
        do {
            $turns++;
            $game->startTurn->run();
            $this->development($game);
            $game->rollFoodBank->run();
            $this->feeding($game);
            $gameOver = $game->runExtinction->run();
            if (!$gameOver) {
                $game->dealCards->run();
            }
        } while (!$gameOver && $turns < self::MAX_TURNS);

        self::assertTrue($gameOver, 'the game ended');
        self::assertSame(0, $cards->deckCount(), 'the game ends only after the deck is empty');
        self::assertContains('last_turn_started', $game->events->names());

        $game->finalScore->run();
        self::assertCount($playerCount, $game->scores->scores);
        foreach ($game->scores->scores as $playerId => [$score]) {
            self::assertSame(2 * count($game->board()->animalsOf($playerId)), $score);
        }
        foreach ($game->board()->animals() as $animal) {
            self::assertSame(0, $animal->blue());
        }
    }

    private function development(TestGame $game): void
    {
        $played = [];
        while (($player = $game->nextActor->run(Phase::Development)) !== null) {
            $wantsToPlay = ($played[$player] ?? 0) < 2 || $game->passDevelopment->mustPlay($player);
            if ($wantsToPlay && $game->cards->hand($player) !== []) {
                $game->playAnimal->run($player, $game->cards->hand($player)[0]);
                $played[$player] = ($played[$player] ?? 0) + 1;
            } else {
                $game->passDevelopment->run($player);
            }
        }
    }

    private function feeding(TestGame $game): void
    {
        while (($player = $game->nextActor->run(Phase::Feeding)) !== null) {
            $game->takeFood->run($player, $game->takeFood->options($player)[0]);
        }
    }
}
