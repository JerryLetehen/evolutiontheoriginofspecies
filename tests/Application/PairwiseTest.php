<?php

declare(strict_types=1);

namespace Tests\Application;

use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\TurnStep;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\AttachedTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\FeedingAct;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Link;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryCardZones;
use Tests\Support\TestGame;

/** Slice 6: Communication, Cooperation, Symbiosis (docs/spec/03-traits.md, open-questions.md 42-49). */
final class PairwiseTest extends TestCase
{
    private int $nextCard = 500;

    private function link(string $traitId, int $a, int $b): Link
    {
        return new Link($this->nextCard++, 'x', $traitId, Face::Top, $a, $b);
    }

    private function trait(string $traitId, int $foodModifier = 0): AttachedTrait
    {
        return new AttachedTrait($this->nextCard++, 'x', $traitId, Face::Top, $foodModifier);
    }

    /** Animals 1..$count of player 11, plus animal 9 of player 22. */
    private function animals(int $count = 3): array
    {
        $out = [];
        for ($i = 1; $i <= $count; $i++) {
            $out[] = new Animal($i, 11, $i);
        }
        $out[] = new Animal(9, 22, 1);

        return $out;
    }

    /**
     * @param list<Animal> $animals
     * @param list<Link>   $links
     */
    private function game(array $animals, array $links = [], int $foodBank = 10, ?InMemoryCardZones $cards = null): TestGame
    {
        return new TestGame(
            new Board([11, 22], firstPlayerId: 11, foodBank: $foodBank, animals: $animals, links: $links),
            $cards ?? new InMemoryCardZones([]),
        );
    }

    /** @return list<array{int, string}> [animal id, trait id] of every food_shared event */
    private function shared(TestGame $game): array
    {
        $out = [];
        foreach ($game->events->events as $e) {
            if ($e->name() === 'food_shared') {
                $out[] = [$e->data()['animal_id'], $e->data()['trait_id']];
            }
        }

        return $out;
    }

    // ---- playing

    public function testAPairwiseCardGoesBetweenTwoOwnAnimals(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'cooperation__fat_tissue';
        $game = $this->game($this->animals(2), cards: $cards);

        self::assertSame([70 => ['top' => [1 => [2], 2 => [1]]]], $game->playTrait->pairOptions(11));
        self::assertSame([70 => ['bottom' => [1, 2]]], $game->playTrait->options(11), 'the single face still plays on one animal');

        $game->playTrait->runPair(11, 70, 1, 2, Face::Top);

        $links = $game->board()->links();
        self::assertCount(1, $links);
        self::assertSame([1, 2, 'cooperation'], [$links[0]->animalA, $links[0]->animalB, $links[0]->traitId]);
        self::assertSame([], $cards->hand(11));
        self::assertSame(['pair_trait_played'], $game->events->names());
    }

    public function testTheSameTraitCannotJoinTheSamePairTwice(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'cooperation__fat_tissue';
        $game = $this->game($this->animals(2), [$this->link('cooperation', 2, 1)], cards: $cards);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::PAIR_TRAIT_ALREADY_THERE));
        $game->playTrait->runPair(11, 70, 1, 2, Face::Top);
    }

    public function testDifferentTraitsMayJoinTheSamePair(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'communication__carnivorous';
        $game = $this->game($this->animals(2), [$this->link('cooperation', 1, 2)], cards: $cards);

        $game->playTrait->runPair(11, 70, 1, 2, Face::Top);

        self::assertCount(2, $game->board()->links());
    }

    public function testEveryPairOfFourAnimalsMayHaveCooperation(): void
    {
        $links = [];
        foreach ([[1, 2], [1, 3], [1, 4], [2, 3], [2, 4]] as [$a, $b]) {
            $links[] = $this->link('cooperation', $a, $b);
        }
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'cooperation__fat_tissue';
        $game = $this->game($this->animals(4), $links, cards: $cards);

        $game->playTrait->runPair(11, 70, 3, 4, Face::Top);

        self::assertCount(6, $game->board()->links());
    }

    public function testAPairNeedsTwoOwnAnimals(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'symbiosis';
        $game = $this->game($this->animals(2), cards: $cards);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::WRONG_ANIMAL));
        $game->playTrait->runPair(11, 70, 1, 9, Face::Top);
    }

    public function testSymbiosisBothWaysIsNotAllowed(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'symbiosis';
        $game = $this->game($this->animals(2), [$this->link('symbiosis', 1, 2)], cards: $cards);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::PAIR_TRAIT_ALREADY_THERE));
        $game->playTrait->runPair(11, 70, 2, 1, Face::Top);
    }

    public function testASymbiosisChainIsAllowedButARingIsNot(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'symbiosis';
        $game = $this->game($this->animals(3), [$this->link('symbiosis', 1, 2), $this->link('symbiosis', 2, 3)], cards: $cards);

        $options = $game->playTrait->pairOptions(11)[70]['top'];
        self::assertNotContains(1, $options[3] ?? [], '3 -> 1 would close the ring');

        $this->expectExceptionObject(new RuleViolation(RuleViolation::PAIR_LOOP));
        $game->playTrait->runPair(11, 70, 3, 1, Face::Top);
    }

    // ---- Communication

    public function testCommunicationTakesARedTokenForThePartner(): void
    {
        $game = $this->game($this->animals(2), [$this->link('communication', 1, 2)], foodBank: 5);

        self::assertFalse($game->takeFood->run(11, 1));

        $board = $game->board();
        self::assertSame([1, 1], [$board->animal(1)->red(), $board->animal(2)->red()]);
        self::assertSame(3, $board->foodBank);
        self::assertSame([[2, 'communication']], $this->shared($game));
    }

    public function testACommunicationTokenThePartnerCannotTakeStaysInTheBank(): void
    {
        $animals = $this->animals(2);
        $animals[1]->addRed();   // animal 2 is FED, no fat
        $game = $this->game($animals, [$this->link('communication', 1, 2)], foodBank: 5);

        $game->takeFood->run(11, 1);

        self::assertSame(4, $game->board()->foodBank);
        self::assertSame([], $this->shared($game));
    }

    public function testWithTooFewTokensTheOwnerPicksTheCommunicationPartner(): void
    {
        $game = $this->game($this->animals(3), [$this->link('communication', 1, 2), $this->link('communication', 1, 3)], foodBank: 2);

        self::assertTrue($game->takeFood->run(11, 1), 'two links, one token left');
        self::assertSame(['kind' => 'animal', 'fromAnimalId' => 1, 'animalIds' => [2, 3], 'traitIds' => []], $game->shareFood->options());

        self::assertSame(TurnStep::Done, $game->shareFood->run(11, 3));

        $board = $game->board();
        self::assertSame([1, 0, 1], [$board->animal(1)->red(), $board->animal(2)->red(), $board->animal(3)->red()]);
        self::assertSame(0, $board->foodBank);
        self::assertNull($board->share);
    }

    public function testWithEnoughTokensNobodyIsAsked(): void
    {
        $game = $this->game($this->animals(3), [$this->link('communication', 1, 2), $this->link('communication', 1, 3)], foodBank: 3);

        self::assertFalse($game->takeFood->run(11, 1));

        self::assertSame(0, $game->board()->foodBank);
    }

    public function testACommunicationRingEnds(): void
    {
        $links = [$this->link('communication', 1, 2), $this->link('communication', 2, 3), $this->link('communication', 3, 1)];
        $game = $this->game($this->animals(3), $links, foodBank: 10);

        $game->takeFood->run(11, 1);

        $board = $game->board();
        self::assertSame([1, 1, 1], [$board->animal(1)->red(), $board->animal(2)->red(), $board->animal(3)->red()]);
        self::assertSame(7, $board->foodBank, 'every animal is FED, so the extra tokens stay');
    }

    // ---- order of pairwise traits (item 48: the owner picks when more than one would fire)

    /** The owner's example: B has Communication and Cooperation on one pair, the bank has 2 red tokens. */
    private function orderGame(): TestGame
    {
        $links = [$this->link('communication', 1, 2), $this->link('cooperation', 1, 2)];

        return $this->game([new Animal(1, 11, 1), new Animal(2, 11, 2), new Animal(9, 22, 1)], $links, foodBank: 2);
    }

    public function testWithTwoLinksFiringTheOwnerPicksTheOrder(): void
    {
        $game = $this->orderGame();

        self::assertTrue($game->takeFood->run(11, 1));
        self::assertSame(['kind' => 'order', 'fromAnimalId' => 1, 'animalIds' => [], 'traitIds' => ['communication', 'cooperation']], $game->shareFood->options());
    }

    public function testCommunicationFirstTakesTheLastRedToken(): void
    {
        $game = $this->orderGame();
        $game->takeFood->run(11, 1);

        self::assertSame(TurnStep::Done, $game->shareFood->runOrder(11, 'communication'));

        $board = $game->board();
        self::assertSame(0, $board->foodBank, 'the other player gets nothing');
        self::assertSame([1, 0], [$board->animal(2)->red(), $board->animal(2)->blue()]);
    }

    public function testCooperationFirstLeavesTheRedTokenInTheBank(): void
    {
        $game = $this->orderGame();
        $game->takeFood->run(11, 1);

        self::assertSame(TurnStep::Done, $game->shareFood->runOrder(11, 'cooperation'));

        $board = $game->board();
        self::assertSame(1, $board->foodBank, 'the partner is FED, so Communication has nothing to do');
        self::assertSame([0, 1], [$board->animal(2)->red(), $board->animal(2)->blue()]);
    }

    public function testOnlyOneLinkFiringNeedsNoPick(): void
    {
        $animals = [new Animal(1, 11, 1), new Animal(2, 11, 2), new Animal(9, 22, 1)];
        $game = $this->game($animals, [$this->link('communication', 1, 2), $this->link('cooperation', 1, 2)], foodBank: 1);

        self::assertFalse($game->takeFood->run(11, 1), 'the bank is empty after the take, so only Cooperation can fire');

        self::assertSame(1, $game->board()->animal(2)->blue());
    }

    public function testAnOrderThatIsNotOfferedIsRefused(): void
    {
        $game = $this->orderGame();
        $game->takeFood->run(11, 1);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::NO_SHARE));
        $game->shareFood->runOrder(11, 'symbiosis');
    }

    public function testAPlayerWhoLeftUsesCommunicationFirst(): void
    {
        $game = $this->orderGame();
        $game->takeFood->run(11, 1);

        self::assertSame(TurnStep::Done, $game->shareFood->zombie(11));

        self::assertSame(0, $game->board()->foodBank);
    }

    // ---- Cooperation

    public function testCooperationGivesTheOtherAnimalABlueToken(): void
    {
        $game = $this->game($this->animals(2), [$this->link('cooperation', 1, 2)], foodBank: 5);

        $game->takeFood->run(11, 1);

        $board = $game->board();
        self::assertSame([1, 0], [$board->animal(1)->red(), $board->animal(1)->blue()]);
        self::assertSame(1, $board->animal(2)->blue());
        self::assertSame(4, $board->foodBank, 'blue tokens do not come from the bank');
    }

    public function testCooperationOnEveryPairGivesEachAnimalOneToken(): void
    {
        $links = [];
        foreach ([[1, 2], [1, 3], [1, 4], [2, 3], [2, 4], [3, 4]] as [$a, $b]) {
            $links[] = $this->link('cooperation', $a, $b);
        }
        $animals = $this->animals(4);
        foreach ([1, 2, 3] as $i) {
            $animals[$i] = new Animal($i + 1, 11, $i + 1, traits: [$this->trait('carnivorous', 1)]);   // need 2, so a second token would fit
        }
        $game = $this->game($animals, $links, foodBank: 5);

        $game->takeFood->run(11, 1);

        $board = $game->board();
        self::assertSame([1, 1, 1], [$board->animal(2)->blue(), $board->animal(3)->blue(), $board->animal(4)->blue()]);
        self::assertSame(0, $board->animal(1)->blue(), 'the token never comes back to the first animal');
    }

    public function testAnEatingCarnivorePassesBothTokensToItsPartner(): void
    {
        $carnivore = new Animal(1, 11, 1, traits: [$this->trait('carnivorous', 1)]);
        $partner = new Animal(2, 11, 2, traits: [$this->trait('carnivorous', 1)]);
        $game = $this->game([$carnivore, $partner, new Animal(9, 22, 1)], [$this->link('cooperation', 1, 2)]);

        $game->attack->run(11, 1, 9);

        self::assertSame(2, $game->board()->animal(2)->blue(), 'one Cooperation token per reward token (item 49)');
        self::assertSame([[2, 'cooperation'], [2, 'cooperation']], $this->shared($game));
    }

    public function testCommunicationRedTriggersCooperation(): void
    {
        $game = $this->game($this->animals(3), [$this->link('communication', 1, 2), $this->link('cooperation', 2, 3)], foodBank: 5);

        $game->takeFood->run(11, 1);

        self::assertSame([[2, 'communication'], [3, 'cooperation']], $this->shared($game));
    }

    // ---- Symbiosis

    public function testTheProtectedAnimalCannotBeAttackedWhileTheSymbiontLives(): void
    {
        $carnivore = new Animal(9, 22, 1, traits: [$this->trait('carnivorous', 1)]);
        $game = $this->game([new Animal(1, 11, 1), new Animal(2, 11, 2), $carnivore], [$this->link('symbiosis', 1, 2)]);

        self::assertSame([9 => [1]], $game->attack->options(22));
    }

    public function testTheProtectedAnimalEatsOnlyAfterTheSymbiontIsFed(): void
    {
        $game = $this->game($this->animals(2), [$this->link('symbiosis', 1, 2)], foodBank: 5);

        self::assertSame([1], $game->takeFood->options(11));

        $game->takeFood->run(11, 1);
        $board = $game->board();
        $board->act = new FeedingAct();   // the player's next feeding turn
        $game->boards->save($board);

        self::assertSame([2], $game->takeFood->options(11));
    }

    public function testCommunicationFeedsTheProtectedAnimalOnceTheSymbiontIsFed(): void
    {
        // The rules example: take a red token for the symbiont, then Communication feeds the other one.
        $game = $this->game($this->animals(2), [$this->link('symbiosis', 1, 2), $this->link('communication', 1, 2)], foodBank: 5);

        $game->takeFood->run(11, 1);

        self::assertSame(1, $game->board()->animal(2)->red());
    }

    public function testCooperationToABlockedAnimalIsLost(): void
    {
        $symbiont = new Animal(1, 11, 1, traits: [$this->trait('carnivorous', 1)]);   // needs 2
        $game = $this->game([$symbiont, new Animal(2, 11, 2), new Animal(9, 22, 1)], [$this->link('symbiosis', 1, 2), $this->link('cooperation', 1, 2)], foodBank: 5);

        $game->takeFood->run(11, 1);

        self::assertSame(0, $game->board()->animal(2)->food());
        self::assertSame(4, $game->board()->foodBank);
    }

    public function testABlockedHungryAnimalDoesNotForceATake(): void
    {
        $animals = $this->animals(2);
        $game = $this->game($animals, [$this->link('symbiosis', 1, 2)], foodBank: 5);
        $game->takeFood->run(11, 1);   // symbiont FED

        self::assertTrue($game->takeFood->mustTake(11), 'now 2 may eat, so it must');

        $other = $this->game($this->animals(2), [$this->link('symbiosis', 1, 2)], foodBank: 5);
        self::assertTrue($other->takeFood->mustTake(11), 'the symbiont is hungry');
        self::assertSame([1], $other->takeFood->hungryOptions(11), 'only the symbiont may be fed');
    }

    // ---- links leave with their animals

    public function testAnEatenAnimalTakesItsLinksToTheDiscardPile(): void
    {
        $cards = new InMemoryCardZones([]);
        $link = $this->link('cooperation', 1, 2);
        $carnivore = new Animal(9, 22, 1, traits: [$this->trait('carnivorous', 1)]);
        $game = $this->game([new Animal(1, 11, 1), new Animal(2, 11, 2), $carnivore], [$link], cards: $cards);

        $game->attack->run(22, 9, 1);

        self::assertSame([], $game->board()->links());
        self::assertSame([1, $link->cardId], $cards->discards[11]);
    }

    public function testExtinctionRemovesTheLinksOfDeadAnimals(): void
    {
        $cards = new InMemoryCardZones([]);
        $link = $this->link('communication', 1, 2);
        $fed = new Animal(2, 11, 2, red: 1);
        $game = $this->game([new Animal(1, 11, 1), $fed, new Animal(9, 22, 1, red: 1)], [$link], cards: $cards);

        $game->runExtinction->run();

        self::assertSame([], $game->board()->links());
        self::assertSame([1, $link->cardId], $cards->discards[11]);
    }

    public function testTailLossCannotDropAPairwiseCard(): void
    {
        $link = $this->link('cooperation', 1, 2);
        $tail = $this->trait('tail_loss');
        $fat = $this->trait('fat_tissue');
        $carnivore = new Animal(9, 22, 1, traits: [$this->trait('carnivorous', 1)]);
        $game = $this->game([new Animal(1, 11, 1, traits: [$tail, $fat]), new Animal(2, 11, 2), $carnivore], [$link]);
        $game->attack->run(22, 9, 1);

        self::assertSame([$tail->cardId, $fat->cardId], $game->defend->options()['defenses'][0]->choices, 'item 50, working rule');

        $this->expectExceptionObject(new RuleViolation(RuleViolation::DEFENSE_NOT_ALLOWED));
        $game->defend->run(11, 'tail_loss', $link->cardId);
    }

    public function testAPairwiseCardScoresOnce(): void
    {
        $game = $this->game([new Animal(1, 11, 1, red: 1), new Animal(2, 11, 2, red: 1)], [$this->link('cooperation', 1, 2)]);

        $game->finalScore->run();

        self::assertSame(2 + 2 + 1, $game->scores->scores[11][0]);
    }
}
