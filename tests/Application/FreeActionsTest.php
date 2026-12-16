<?php

declare(strict_types=1);

namespace Tests\Application;

use Bga\Games\EvolutionTheOriginofSpecies\Application\Snapshot\BoardSnapshot;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\TurnStep;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\AttachedTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Link;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryCardZones;
use Tests\Support\TestGame;

/** Slice 7: Grazing, Piracy, Hibernation Ability (docs/spec/03-traits.md, open-questions.md 30, 35, 36, 51). */
final class FreeActionsTest extends TestCase
{
    private int $nextCard = 500;

    private function trait(string $traitId, int $foodModifier = 0, ?int $lastUsedTurn = null): AttachedTrait
    {
        return new AttachedTrait(
            $this->nextCard++,
            'x',
            $traitId,
            Face::Top,
            $foodModifier,
            lastUsedTurn: $lastUsedTurn,
            fedWhenUsed: $traitId === 'hibernation_ability',
        );
    }

    /** @param list<Animal> $animals */
    private function game(array $animals, int $foodBank = 5, int $turnNo = 3, bool $lastTurn = false, array $links = []): TestGame
    {
        return new TestGame(
            new Board([11, 22], firstPlayerId: 11, turnNo: $turnNo, foodBank: $foodBank, animals: $animals, lastTurn: $lastTurn, links: $links),
            new InMemoryCardZones([]),
        );
    }

    // ---- Grazing

    public function testGrazingDestroysARedTokenAndTheTurnGoesOn(): void
    {
        $game = $this->game([new Animal(1, 11, 1, red: 1, traits: [$this->trait('grazing'), $this->trait('fat_tissue')])], foodBank: 3);

        self::assertSame(TurnStep::Continue, $game->freeActions->graze(11, 1), 'it may still store fat');

        self::assertSame(2, $game->board()->foodBank);
        self::assertSame(['food_destroyed'], $game->events->names());
    }

    public function testEachGrazingOncePerFeedingTurn(): void
    {
        $game = $this->game([
            new Animal(1, 11, 1, red: 1, traits: [$this->trait('grazing')]),
            new Animal(2, 11, 2, red: 1, traits: [$this->trait('grazing')]),
            new Animal(3, 22, 1),
        ], foodBank: 5);

        $game->freeActions->graze(11, 1);
        self::assertSame([2], $game->freeActions->options(11)['grazing'], 'two animals with Grazing: up to 2 tokens');
        $game->freeActions->graze(11, 2);

        self::assertSame([], $game->freeActions->options(11)['grazing']);
        self::assertSame(3, $game->board()->foodBank);
    }

    public function testGrazingIsReadyAgainInTheNextFeedingTurn(): void
    {
        $game = $this->game([new Animal(1, 11, 1, red: 1, traits: [$this->trait('grazing')]), new Animal(2, 22, 1, red: 1), new Animal(3, 22, 2)], foodBank: 5);
        $game->freeActions->graze(11, 1);

        $board = $game->board();
        $board->cursor = 22;
        $game->boards->save($board);
        $game->nextActor->run(Phase::Feeding);

        self::assertSame([1], $game->freeActions->options(11)['grazing']);
    }

    public function testGrazingMayTakeTheLastTokenEvenFromAHungryPlayer(): void
    {
        $game = $this->game([new Animal(1, 11, 1, traits: [$this->trait('grazing')])], foodBank: 1);

        self::assertSame(TurnStep::Done, $game->freeActions->graze(11, 1), 'item 51: the bank is empty, nothing left to do');
        self::assertSame(0, $game->board()->foodBank);
        self::assertFalse($game->takeFood->mustTake(11));
    }

    /** Item 56: everybody FED and every Fat Tissue full, so Grazing changes nothing. */
    public function testGrazingIsNotOfferedWhenEveryAnimalIsFedAndFatIsFull(): void
    {
        $game = $this->game([new Animal(1, 11, 1, red: 1, traits: [$this->trait('grazing')]), new Animal(2, 22, 1, red: 1)], foodBank: 3);

        self::assertSame([], $game->freeActions->options(11)['grazing']);
        $this->expectException(RuleViolation::class);
        $game->freeActions->graze(11, 1);
    }

    public function testGrazingIsOfferedWhenAFedAnimalHasAnEmptyFatTissue(): void
    {
        $fat = new AttachedTrait($this->nextCard++, 'x', 'fat_tissue', Face::Top);
        $game = $this->game([
            new Animal(1, 11, 1, red: 1, traits: [$this->trait('grazing')]),
            new Animal(2, 22, 1, red: 1, traits: [$fat]),
        ], foodBank: 3);

        self::assertSame([1], $game->freeActions->options(11)['grazing']);
    }

    public function testGrazingKeepsAFedPlayerInThePhase(): void
    {
        $game = $this->game([new Animal(1, 11, 1, red: 1, traits: [$this->trait('grazing')]), new Animal(2, 22, 1)], foodBank: 3);
        $board = $game->board();
        $board->cursor = 22;
        $game->boards->save($board);

        self::assertSame(11, $game->nextActor->run(Phase::Feeding), 'not passed by the game');
        self::assertTrue($game->passFeeding->mayEndTurn(11), 'but may skip (item 34c)');
    }

    /** Owner report 2026-12-01: after A hibernates, B must still be offered Grazing. */
    public function testGrazingIsOfferedToTheNextPlayerAfterAHibernation(): void
    {
        foreach ([1, 3] as $bank) {
            foreach ([0, 1] as $bRed) {
                $game = $this->game([
                    new Animal(1, 11, 1, traits: [$this->trait('hibernation_ability')]),
                    new Animal(2, 22, 1, red: $bRed, traits: [$this->trait('grazing')]),
                    new Animal(3, 22, 2),
                ], foodBank: $bank, turnNo: 2);
                $board = $game->board();
                $board->beginPhase();
                $game->boards->save($board);

                self::assertSame(11, $game->nextActor->run(Phase::Feeding));
                self::assertSame(TurnStep::Done, $game->freeActions->hibernate(11, 1));
                self::assertSame(22, $game->nextActor->run(Phase::Feeding));
                self::assertSame([2], $game->freeActions->options(22)['grazing'], "bank $bank, B red $bRed");
            }
        }
    }

    /** Item 53: everyone else passed and all own animals are FED, so Grazing would change nothing. */
    public function testGrazingIsNotOfferedWhenNobodyElseCanEat(): void
    {
        $game = $this->game([new Animal(1, 11, 1, red: 1, traits: [$this->trait('grazing')]), new Animal(2, 22, 1)], foodBank: 3);
        $board = $game->board();
        $board->pass(22);
        $board->cursor = 22;
        $game->boards->save($board);

        self::assertSame([], $game->freeActions->options(11)['grazing']);
        self::assertNull($game->nextActor->run(Phase::Feeding), 'the player is passed by the game, the phase ends');
    }

    public function testGrazingIsStillOfferedWithAnOwnHungryAnimalWhenOthersPassed(): void
    {
        $game = $this->game([new Animal(1, 11, 1, traits: [$this->trait('grazing')]), new Animal(2, 22, 1)], foodBank: 3);
        $board = $game->board();
        $board->pass(22);
        $game->boards->save($board);

        self::assertSame([1], $game->freeActions->options(11)['grazing'], 'item 51: it may starve its own animals');
    }

    // ---- Piracy

    public function testPiracyTakesARedTokenFirstAndGivesThePirateABlueToken(): void
    {
        $victim = new Animal(2, 22, 1, red: 1, blue: 1, traits: [$this->trait('carnivorous', 1), $this->trait('high_body_weight', 1)]);
        $game = $this->game([new Animal(1, 11, 1, traits: [$this->trait('piracy'), $this->trait('carnivorous', 1)]), $victim]);

        self::assertSame([1 => [2]], $game->freeActions->options(11)['piracy']);
        self::assertSame(TurnStep::Continue, $game->freeActions->pirate(11, 1, 2));

        $board = $game->board();
        self::assertSame([0, 1], [$board->animal(2)->red(), $board->animal(2)->blue()]);
        self::assertSame(1, $board->animal(1)->blue());
        self::assertTrue($board->animal(1)->trait('piracy')->used, 'once per turn');
        self::assertSame(['token_stolen'], $game->events->names());
        self::assertTrue($game->events->events[0]->data()['red']);
    }

    public function testPiracyNeedsAVictimThatAteAndIsNotFed(): void
    {
        $game = $this->game([
            new Animal(1, 11, 1, traits: [$this->trait('piracy')]),
            new Animal(2, 22, 1),                                               // ate nothing
            new Animal(3, 22, 2, red: 1),                                       // FED
            new Animal(4, 11, 2, red: 1, traits: [$this->trait('carnivorous', 1)]),   // own, hungry, ate
        ]);

        self::assertSame([1 => [4]], $game->freeActions->options(11)['piracy'], 'own animals count (item 11)');
    }

    public function testAfterPiracyNoFatAndNoPassWhileFoodCanBeTaken(): void
    {
        $fat = new AttachedTrait($this->nextCard++, 'x', 'fat_tissue', Face::Top, fat: true);
        $pirate = new Animal(1, 11, 1, red: 1, traits: [$this->trait('piracy'), $this->trait('carnivorous', 1), $this->trait('high_body_weight', 1)]);
        $hungry = new Animal(3, 11, 2, traits: [$fat]);
        $victim = new Animal(2, 22, 1, red: 1, traits: [$this->trait('carnivorous', 1)]);
        $game = $this->game([$pirate, $hungry, $victim], foodBank: 3);
        self::assertNotSame([], $game->useFat->options(11));

        $game->freeActions->pirate(11, 1, 2);

        self::assertSame([], $game->useFat->options(11), 'item 35: never close with fat after Piracy');
        self::assertFalse($game->passFeeding->mayEndTurn(11));
    }

    public function testAfterPiracyWithNoFoodOrAttackTheTurnEndsByItself(): void
    {
        $game = $this->game([
            new Animal(1, 11, 1, traits: [$this->trait('piracy')]),
            new Animal(2, 22, 1, red: 1, traits: [$this->trait('carnivorous', 1)]),
        ], foodBank: 0);

        self::assertSame(TurnStep::Done, $game->freeActions->pirate(11, 1, 2));
    }

    public function testThePirateBlueTokenFiresCooperation(): void
    {
        $link = new Link($this->nextCard++, 'x', 'cooperation', Face::Top, 1, 3);
        $game = $this->game([
            new Animal(1, 11, 1, traits: [$this->trait('piracy')]),
            new Animal(3, 11, 2),
            new Animal(2, 22, 1, red: 1, traits: [$this->trait('carnivorous', 1)]),
        ], links: [$link]);

        $game->freeActions->pirate(11, 1, 2);

        self::assertSame(1, $game->board()->animal(3)->blue());
        self::assertSame(['token_stolen', 'food_shared'], $game->events->names());
    }

    public function testAPirateThatCannotEatHasNoPiracy(): void
    {
        $victim = new Animal(2, 22, 1, red: 1, traits: [$this->trait('carnivorous', 1)]);
        $fed = $this->game([new Animal(1, 11, 1, red: 1, traits: [$this->trait('piracy')]), $victim]);
        $fedWithFat = $this->game([new Animal(1, 11, 1, red: 1, traits: [$this->trait('piracy'), $this->trait('fat_tissue')]), $victim]);

        self::assertSame([], $fed->freeActions->options(11)['piracy'], 'item 52: FED, no free fat');
        self::assertSame([1 => [2]], $fedWithFat->freeActions->options(11)['piracy'], 'FED, but the token fits into fat');
    }

    public function testAUsedPiracyIsNotOffered(): void
    {
        $game = $this->game([
            new Animal(1, 11, 1, traits: [$this->trait('piracy')]),
            new Animal(2, 22, 1, red: 1, traits: [$this->trait('carnivorous', 1), $this->trait('high_body_weight', 1)]),
        ]);
        $game->freeActions->pirate(11, 1, 2);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::ACTION_NOT_ALLOWED));
        $game->freeActions->pirate(11, 1, 2);
    }

    // ---- Hibernation

    public function testHibernationMakesTheAnimalFedAndTheTurnGoesOn(): void
    {
        $game = $this->game([new Animal(1, 11, 1, traits: [$this->trait('hibernation_ability')]), new Animal(2, 11, 2)]);

        self::assertSame(TurnStep::Continue, $game->freeActions->hibernate(11, 1));

        $animal = $game->board()->animal(1);
        self::assertTrue($animal->isFed());
        self::assertSame(3, $animal->trait('hibernation_ability')->lastUsedTurn);
        self::assertSame([2], $game->takeFood->hungryOptions(11), 'only the other animal still must eat');
    }

    public function testAHibernatingAnimalSurvivesExtinction(): void
    {
        $game = $this->game([new Animal(1, 11, 1, traits: [$this->trait('hibernation_ability')])]);
        $game->freeActions->hibernate(11, 1);

        $game->runExtinction->run();

        self::assertTrue($game->board()->hasAnimal(1));
    }

    public function testNotTwoTurnsInARow(): void
    {
        $lastTurn = $this->game([new Animal(1, 11, 1, traits: [$this->trait('hibernation_ability', lastUsedTurn: 2)])], turnNo: 3);
        $twoAgo = $this->game([new Animal(1, 11, 1, traits: [$this->trait('hibernation_ability', lastUsedTurn: 1)])], turnNo: 3);

        self::assertSame([], $lastTurn->freeActions->options(11)['hibernation']);
        self::assertSame([1], $twoAgo->freeActions->options(11)['hibernation']);
    }

    public function testHibernationRestsInTheNextTurnOnly(): void
    {
        $trait = $this->trait('hibernation_ability', lastUsedTurn: 3);

        self::assertFalse($trait->isResting(3));
        self::assertTrue($trait->isResting(4));
        self::assertFalse($trait->isResting(5));
        self::assertFalse($this->trait('hibernation_ability')->isResting(1));
    }

    public function testNotInTheLastTurn(): void
    {
        $game = $this->game([new Animal(1, 11, 1, traits: [$this->trait('hibernation_ability')])], lastTurn: true);

        self::assertSame([], $game->freeActions->options(11)['hibernation']);
    }

    public function testAFedAnimalDoesNotHibernate(): void
    {
        $game = $this->game([new Animal(1, 11, 1, red: 1, traits: [$this->trait('hibernation_ability')])]);

        self::assertSame([], $game->freeActions->options(11)['hibernation']);
    }

    public function testAHibernatingBurrowerIsProtected(): void
    {
        $game = $this->game([
            new Animal(1, 11, 1, traits: [$this->trait('hibernation_ability'), $this->trait('burrowing')]),
            new Animal(2, 22, 1, traits: [$this->trait('carnivorous', 1)]),
        ]);
        self::assertSame([2 => [1]], $game->attack->options(22));

        $game->freeActions->hibernate(11, 1);

        self::assertSame([], $game->attack->options(22), 'Hibernation counts as FED (item 28)');
    }

    public function testHibernationEndsInTheDrawPhaseButIsRemembered(): void
    {
        $cards = new InMemoryCardZones(range(1, 20));
        $game = new TestGame(
            new Board([11, 22], firstPlayerId: 11, turnNo: 3, foodBank: 5, animals: [new Animal(1, 11, 1, traits: [$this->trait('hibernation_ability')])]),
            $cards,
        );
        $game->freeActions->hibernate(11, 1);
        $game->runExtinction->run();
        $game->dealCards->run();

        $trait = $game->board()->animal(1)->trait('hibernation_ability');
        self::assertFalse($trait->used);
        self::assertSame(3, $trait->lastUsedTurn);
        self::assertFalse($game->board()->animal(1)->isFed());
    }

    // ---- Grazing after the closing action (item 35)

    private function startFeeding(TestGame $game): void
    {
        $board = $game->board();
        $board->beginPhase();
        $game->boards->save($board);
        self::assertSame(11, $game->nextActor->run(Phase::Feeding));
    }

    private function grazerAndHungry(): TestGame
    {
        return $this->game([
            new Animal(1, 11, 1, traits: [$this->trait('grazing')]),
            new Animal(2, 22, 1),
            new Animal(3, 22, 2),
        ], foodBank: 4);
    }

    public function testGrazingIsStillOfferedAfterTakingFood(): void
    {
        $game = $this->grazerAndHungry();
        $this->startFeeding($game);

        $game->takeFood->run(11, 1);

        self::assertSame(11, $game->nextActor->run(Phase::Feeding), 'same player, the turn is not over');
        self::assertSame([1], $game->freeActions->options(11)['grazing']);
        self::assertSame([], $game->takeFood->options(11), 'no second closing action');
        self::assertSame([], $game->attack->options(11));
        self::assertTrue($game->passFeeding->mayEndTurn(11));
    }

    public function testGrazingAfterTheClosingActionEndsTheTurn(): void
    {
        $game = $this->grazerAndHungry();
        $this->startFeeding($game);
        $game->takeFood->run(11, 1);

        self::assertSame(TurnStep::Done, $game->freeActions->graze(11, 1));

        self::assertSame(22, $game->nextActor->run(Phase::Feeding));
        self::assertSame(2, $game->board()->foodBank);
    }

    public function testEndTurnDoesNotPassThePlayerForTheNextRounds(): void
    {
        $game = $this->grazerAndHungry();
        $this->startFeeding($game);
        $game->takeFood->run(11, 1);

        $game->passFeeding->endTurn(11);

        self::assertFalse($game->board()->hasPassed(11));
        self::assertSame(22, $game->nextActor->run(Phase::Feeding));
        $game->takeFood->run(22, 2);
        self::assertSame(11, $game->nextActor->run(Phase::Feeding), 'player 11 plays the next round');
        self::assertSame([1], $game->freeActions->options(11)['grazing']);
    }

    public function testEndTurnIsRefusedBeforeTheClosingAction(): void
    {
        $game = $this->grazerAndHungry();
        $this->startFeeding($game);

        $this->expectException(RuleViolation::class);
        $game->passFeeding->endTurn(11);
    }

    public function testOnlyGrazingIsOfferedAfterTheClosingAction(): void
    {
        $game = $this->game([
            new Animal(1, 11, 1, traits: [$this->trait('grazing'), $this->trait('hibernation_ability')]),
            new Animal(2, 22, 1, red: 0),
        ], foodBank: 4);
        $this->startFeeding($game);
        $game->takeFood->run(11, 1);

        $options = $game->freeActions->options(11);

        self::assertSame([1], $options['grazing']);
        self::assertSame([], $options['hibernation']);
        self::assertSame([], $options['piracy']);
        $this->expectException(RuleViolation::class);
        $game->freeActions->hibernate(11, 1);
    }

    public function testNoGrazingLeftMeansTheNextPlayerGoesAtOnce(): void
    {
        $game = $this->game([new Animal(1, 11, 1), new Animal(2, 22, 1)], foodBank: 4);
        $this->startFeeding($game);
        $game->takeFood->run(11, 1);

        self::assertSame(22, $game->nextActor->run(Phase::Feeding));
    }

    public function testAFedPlayerMaySkipTheRoundAndStaysInThePhase(): void
    {
        $game = $this->game([
            new Animal(1, 11, 1, red: 1, traits: [$this->trait('grazing')]),
            new Animal(2, 22, 1),
            new Animal(3, 22, 2),
        ], foodBank: 4);
        $this->startFeeding($game);

        self::assertSame([1], $game->freeActions->options(11)['grazing'], 'Grazing is offered to a FED player');
        self::assertTrue($game->passFeeding->mayEndTurn(11), 'Skip round');

        $game->passFeeding->endTurn(11);

        self::assertFalse($game->board()->hasPassed(11));
        self::assertSame(22, $game->nextActor->run(Phase::Feeding));
        $game->takeFood->run(22, 2);
        self::assertSame(11, $game->nextActor->run(Phase::Feeding), 'back in the next round');
        self::assertTrue($game->passFeeding->mayEndTurn(11));
    }

    public function testSkipRoundIsRefusedWhileFoodIsForced(): void
    {
        $game = $this->grazerAndHungry();
        $this->startFeeding($game);

        self::assertFalse($game->passFeeding->mayEndTurn(11));
    }

    // ---- No Pass: the phase ends when nobody has a useful move (item 56)

    public function testARoundOfSkipsEndsThePhaseAndTheGameDoesNotWaitForPass(): void
    {
        $fat = new AttachedTrait($this->nextCard++, 'x', 'fat_tissue', Face::Top);
        $game = $this->game([
            new Animal(1, 11, 1, red: 1, traits: [$this->trait('grazing')]),
            new Animal(2, 22, 1, red: 1, traits: [$this->trait('grazing'), $fat]),
        ], foodBank: 3);
        $this->startFeeding($game);

        $game->passFeeding->endTurn(11);
        self::assertSame(22, $game->nextActor->run(Phase::Feeding), 'one skip is not enough');
        $game->passFeeding->endTurn(22);

        self::assertNull($game->nextActor->run(Phase::Feeding), 'everybody still in the phase skipped');
    }

    public function testAnActionBetweenSkipsStartsTheCountAgain(): void
    {
        $game = $this->game([
            new Animal(1, 11, 1, red: 1, traits: [$this->trait('grazing')]),
            new Animal(2, 22, 1, traits: [$this->trait('grazing')]),
            new Animal(3, 22, 2),
        ], foodBank: 5);
        $this->startFeeding($game);

        $game->passFeeding->endTurn(11);
        self::assertSame(22, $game->nextActor->run(Phase::Feeding));
        $game->takeFood->run(22, 2);
        $game->passFeeding->endTurn(22);

        self::assertSame(11, $game->nextActor->run(Phase::Feeding), 'a closing action came in between');
    }

    // ---- Grazing shows as used for one feeding turn

    public function testTheSnapshotShowsGrazingAsUsedUntilTheTurnEnds(): void
    {
        $game = $this->grazerAndHungry();
        $this->startFeeding($game);
        $cardId = $game->board()->animal(1)->trait('grazing')->cardId;
        $used = static fn (array $snapshot): bool => $snapshot['animals'][0]['traits'][0]['used'];

        self::assertFalse($used(BoardSnapshot::of($game->board())));
        $game->freeActions->graze(11, 1);

        self::assertTrue($used(BoardSnapshot::of($game->board())), 'used this turn');
        self::assertFalse($game->board()->animal(1)->trait('grazing')->used, 'the trait itself is not marked, only the turn');
        self::assertSame(22, $game->nextActor->run(Phase::Feeding));
        self::assertSame(['food_destroyed', 'traits_recovered'], $game->events->names());
        self::assertSame(['player_id' => 11, 'card_ids' => [$cardId]], $game->events->events[1]->data());
        self::assertFalse($used(BoardSnapshot::of($game->board())), 'ready again for the next turn');
    }

    public function testNoRecoveryEventWhenNothingWasUsed(): void
    {
        $game = $this->grazerAndHungry();
        $this->startFeeding($game);
        $game->takeFood->run(11, 1);

        $game->nextActor->run(Phase::Feeding);

        self::assertNotContains('traits_recovered', $game->events->names());
    }
}
