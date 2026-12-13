<?php

declare(strict_types=1);

namespace Tests\Application;

use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\TurnStep;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\DeckBuilder;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryCardZones;
use Tests\Support\TestGame;

/**
 * Plays whole games through the use cases, the same way the BGA states call them, with the real
 * full deck (shuffled with a fixed seed).
 * Development: play a trait if one fits, else an animal, at most 2 cards per turn.
 * Feeding: attack if possible, else feed the first hungry animal, else store fat, else pass.
 * Defenders answer like a player who left: each defense in order, first choice.
 */
final class FullGameTest extends TestCase
{
    private const MAX_TURNS = 100;

    /** @return array<string, array{int}> */
    public static function playerCounts(): array
    {
        return ['2 players' => [2], '3 players' => [3], '4 players' => [4], '5 players' => [5], '8 players' => [8]];
    }

    #[DataProvider('playerCounts')]
    public function testAGameRunsFromSetupToFinalScore(int $playerCount): void
    {
        $players = range(101, 100 + $playerCount);
        $cards = $this->realDeck($playerCount);
        $cards->dealStart($players, 6);
        $game = new TestGame(new Board($players), $cards, array_fill(0, 4 * self::MAX_TURNS, 3), array_fill(0, 1000, 3));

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
            self::assertGreaterThanOrEqual(2 * count($game->board()->animalsOf($playerId)), $score);
        }
        self::assertContains('trait_played', $game->events->names());
        self::assertContains('animal_eaten', $game->events->names());
        self::assertContains('pair_trait_played', $game->events->names());
        self::assertContains('animal_hibernated', $game->events->names());
        self::assertContains('token_stolen', $game->events->names());
    }

    private function realDeck(int $playerCount): InMemoryCardZones
    {
        $types = [];
        foreach ((new DeckBuilder(BaseGame::catalog()))->build($playerCount) as $type => $count) {
            array_push($types, ...array_fill(0, $count, $type));
        }
        mt_srand(1234 + $playerCount);
        shuffle($types);
        $cards = new InMemoryCardZones(range(1, count($types)));
        foreach ($types as $i => $type) {
            $cards->types[$i + 1] = $type;
        }

        return $cards;
    }

    private function development(TestGame $game): void
    {
        $played = [];
        while (($player = $game->nextActor->run(Phase::Development)) !== null) {
            $wantsToPlay = ($played[$player] ?? 0) < 2 || $game->passDevelopment->mustPlay($player);
            $traits = $game->playTrait->options($player);
            $pairs = $game->playTrait->pairOptions($player);
            if ($wantsToPlay && $pairs !== []) {
                $cardId = array_key_first($pairs);
                $face = array_key_first($pairs[$cardId]);
                $first = array_key_first($pairs[$cardId][$face]);
                $game->playTrait->runPair($player, $cardId, $first, $pairs[$cardId][$face][$first][0], Face::from($face));
                $played[$player] = ($played[$player] ?? 0) + 1;
            } elseif ($wantsToPlay && $traits !== []) {
                $cardId = array_key_first($traits);
                $face = array_key_first($traits[$cardId]);
                $game->playTrait->run($player, $cardId, $traits[$cardId][$face][0], Face::from($face));
                $played[$player] = ($played[$player] ?? 0) + 1;
            } elseif ($wantsToPlay && $game->cards->hand($player) !== []) {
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
            if ($game->passFeeding->mayContinue($player)) {
                $game->passFeeding->endTurn($player);   // closing action done, only Grazing left
                continue;
            }
            if ($this->freeActions($game, $player) === TurnStep::Done) {
                continue;
            }
            $attacks = $game->attack->options($player);
            if ($attacks !== []) {
                $attacker = array_key_first($attacks);
                $defender = $game->attack->run($player, $attacker, $attacks[$attacker][0]);
                while ($defender !== null) {
                    $defender = $game->defend->zombie($defender);   // like AttackResponse::zombie
                }
                while (($picker = $game->shareFood->picker()) !== null) {
                    $game->shareFood->zombie($picker);   // the owner of the linked animals picks
                }
                self::assertNull($game->board()->attack, 'the attack is over before the next player');
            } elseif ($game->takeFood->hungryOptions($player) !== []) {
                $this->share($game, $player, $game->takeFood->run($player, $game->takeFood->hungryOptions($player)[0]));
            } elseif ($game->takeFood->options($player) !== []) {
                $this->share($game, $player, $game->takeFood->run($player, $game->takeFood->options($player)[0]));   // store fat
            } else {
                $game->passFeeding->endTurn($player);
            }
        }
    }

    /** Uses Hibernation, then Piracy, when offered. Returns Done if the feeding turn ended by itself. */
    private function freeActions(TestGame $game, int $player): TurnStep
    {
        $options = $game->freeActions->options($player);
        if ($options['hibernation'] !== []) {
            $step = $game->freeActions->hibernate($player, $options['hibernation'][0]);
            if ($step === TurnStep::Done) {
                return $step;
            }
            $options = $game->freeActions->options($player);
        }
        if ($options['piracy'] !== []) {
            $pirate = array_key_first($options['piracy']);
            $step = $game->freeActions->pirate($player, $pirate, $options['piracy'][$pirate][0]);
            while ($step === TurnStep::SharePick) {
                $step = $game->shareFood->zombie($player);
            }

            return $step;
        }

        return TurnStep::Continue;
    }

    /** Like ShareFood::zombie: takes the first choice until no pick waits. */
    private function share(TestGame $game, int $player, bool $mustPick): void
    {
        $step = $mustPick ? TurnStep::SharePick : TurnStep::Done;
        while ($step === TurnStep::SharePick) {
            $step = $game->shareFood->zombie($player);
        }
        self::assertNull($game->board()->share);
    }
}
