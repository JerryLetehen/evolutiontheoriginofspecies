<?php

declare(strict_types=1);

namespace Tests\Application;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\AttachedTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryCardZones;
use Tests\Support\TestGame;

/** Slice 3: playing traits, Carnivorous attacks, Poisonous, Scavenger, trait scoring. */
final class CarnivorousTest extends TestCase
{
    private int $nextCard = 500;

    private function trait(string $traitId, int $foodModifier = 0, string $cardType = 'x'): AttachedTrait
    {
        return new AttachedTrait($this->nextCard++, $cardType, $traitId, Face::Top, $foodModifier);
    }

    private function carnivore(int $id, int $owner, int $position = 1): Animal
    {
        return new Animal($id, $owner, $position, traits: [$this->trait('carnivorous', 1)]);
    }

    /** @param list<Animal> $animals */
    private function game(array $animals, int $foodBank = 0, ?InMemoryCardZones $cards = null): TestGame
    {
        return new TestGame(new Board([11, 22, 33], firstPlayerId: 11, foodBank: $foodBank, animals: $animals), $cards ?? new InMemoryCardZones([]));
    }

    // ---- playing traits

    public function testPlayingTheBottomFaceAddsCarnivorousAndRaisesTheFoodNeed(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'poisonous__carnivorous';
        $game = $this->game([new Animal(1, 11, 1)], cards: $cards);

        $game->playTrait->run(11, 70, 1, Face::Bottom);

        $animal = $game->board()->animal(1);
        self::assertTrue($animal->has('carnivorous'));
        self::assertSame(Face::Bottom, $animal->trait('carnivorous')->face);
        self::assertSame(2, $animal->foodNeed());
        self::assertSame([], $cards->hand(11));
        self::assertSame(['trait_played'], $game->events->names());
    }

    public function testADisabledFaceCannotBePlayed(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'hibernation_ability__carnivorous';
        $game = $this->game([new Animal(1, 11, 1)], cards: $cards);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::TRAIT_NOT_AVAILABLE));
        $game->playTrait->run(11, 70, 1, Face::Top);
    }

    public function testTraitsGoOnlyOnOwnAnimals(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'scavenger';
        $game = $this->game([new Animal(2, 22, 1)], cards: $cards);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::WRONG_ANIMAL));
        $game->playTrait->run(11, 70, 2, Face::Top);
    }

    public function testNoTwoCarnivorousOnOneAnimal(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'poisonous__carnivorous';
        $game = $this->game([$this->carnivore(1, 11)], cards: $cards);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::TRAIT_ALREADY_THERE));
        $game->playTrait->run(11, 70, 1, Face::Bottom);
    }

    public function testScavengerAndCarnivorousExcludeEachOther(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'scavenger';
        $game = $this->game([$this->carnivore(1, 11)], cards: $cards);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::TRAITS_EXCLUDE_EACH_OTHER));
        $game->playTrait->run(11, 70, 1, Face::Top);
    }

    public function testTraitOptionsListOnlyLegalTargets(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70, 71];
        $cards->types = [70 => 'scavenger', 71 => 'blank'];
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 11, 2), new Animal(3, 22, 1)], cards: $cards);

        self::assertSame([70 => ['top' => [2]]], $game->playTrait->options(11));
    }

    // ---- attack

    public function testACarnivorousEatsAndGetsTwoBlueTokens(): void
    {
        $cards = new InMemoryCardZones([]);
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$this->trait('scavenger')])], cards: $cards);
        // The scavenger is the victim here, so nobody scavenges.

        $game->attack->run(11, 1, 2);

        $board = $game->board();
        self::assertFalse($board->hasAnimal(2));
        self::assertSame(2, $board->animal(1)->blue());
        self::assertTrue($board->animal(1)->isFed());
        self::assertTrue($board->animal(1)->trait('carnivorous')->used);
        self::assertSame(2, $cards->discardCount(22), 'animal card and its trait card');
        self::assertSame(['attack_started', 'animal_eaten'], $game->events->names());
    }

    public function testABlueTokenTheFedAttackerCannotTakeIsLost(): void
    {
        $attacker = $this->carnivore(1, 11);
        $attacker->addRed();
        $game = $this->game([$attacker, new Animal(2, 22, 1)]);

        $game->attack->run(11, 1, 2);

        self::assertSame(1, $game->board()->animal(1)->blue());
        self::assertSame(1, $game->events->events[1]->data()['blue_lost']);
    }

    public function testAFedCarnivorousCannotAttack(): void
    {
        $attacker = $this->carnivore(1, 11);
        $attacker->addRed();
        $attacker->addRed();
        $game = $this->game([$attacker, new Animal(2, 22, 1)]);

        self::assertSame([], $game->attack->options(11));
        $this->expectExceptionObject(new RuleViolation(RuleViolation::ATTACK_NOT_ALLOWED));
        $game->attack->run(11, 1, 2);
    }

    public function testACarnivorousAttacksOnlyOncePerTurn(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1), new Animal(3, 22, 2)]);
        $board = $game->board();
        $board->animal(1)->trait('carnivorous')->used = true;
        $game->boards->save($board);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::ATTACK_NOT_ALLOWED));
        $game->attack->run(11, 1, 2);
    }

    public function testOwnAnimalsCanBeAttackedButNotTheAttackerItself(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 11, 2)]);

        self::assertSame([1 => [2]], $game->attack->options(11));
    }

    public function testOnlyTheOwnerCanUseTheCarnivorous(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1)]);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::ATTACK_NOT_ALLOWED));
        $game->attack->run(22, 1, 2);
    }

    public function testUsedCarnivorousIsReadyAgainAfterTheDraw(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1), new Animal(3, 22, 2)]);
        $game->attack->run(11, 1, 2);

        $game->dealCards->run();

        self::assertFalse($game->board()->animal(1)->trait('carnivorous')->used);
    }

    public function testAttackingReplacesTheForcedFoodTake(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1)], foodBank: 3);

        self::assertNotSame([], $game->takeFood->options(11), 'food is forced');
        $game->attack->run(11, 1, 2);
        self::assertSame(3, $game->board()->foodBank);
    }

    public function testAHungryCarnivorousWithAnEmptyBankKeepsThePlayerInTheFeedingPhase(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, red: 1)], foodBank: 0);
        $board = $game->board();
        $board->beginPhase();
        $game->boards->save($board);

        self::assertSame(11, $game->nextActor->run(Phase::Feeding), 'the attack is a possible move');
        $game->takeFood->assertMayPass(11);   // attacking is optional, so passing is allowed
        self::assertTrue(true);
    }

    // ---- poisonous

    public function testEatingAPoisonousAnimalKillsTheAttackerAtExtinction(): void
    {
        $cards = new InMemoryCardZones([]);
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$this->trait('poisonous')])], cards: $cards);

        $game->attack->run(11, 1, 2);
        self::assertTrue($game->board()->isPoisoned(1));
        self::assertTrue($game->board()->animal(1)->isFed(), 'fed, and still doomed');

        $game->runExtinction->run();

        self::assertFalse($game->board()->hasAnimal(1));
        self::assertSame(2, $cards->discardCount(11), 'carnivore card and its Carnivorous card');
        self::assertSame('poisoned', $game->events->events[3]->data()['reason']);
        self::assertSame([], $game->board()->poisonedAnimals());
    }

    // ---- scavenger

    public function testTheFirstScavengerInOrderGetsABlueToken(): void
    {
        $game = $this->game([
            $this->carnivore(1, 22),
            new Animal(2, 33, 1),
            new Animal(3, 11, 1, traits: [$this->trait('scavenger')]),
            new Animal(4, 33, 2, traits: [$this->trait('scavenger')]),
        ]);

        $game->attack->run(22, 1, 2);

        // Order: attacker's owner (22), then 33, then 11. 33's scavenger comes first.
        self::assertSame(1, $game->board()->animal(4)->blue());
        self::assertSame(0, $game->board()->animal(3)->blue());
        self::assertSame(['attack_started', 'animal_eaten', 'scavenger_fed'], $game->events->names());
    }

    public function testAFedScavengerIsSkipped(): void
    {
        $fed = new Animal(4, 33, 2, red: 1, traits: [$this->trait('scavenger')]);
        $game = $this->game([
            $this->carnivore(1, 22),
            new Animal(2, 33, 1),
            new Animal(3, 11, 1, traits: [$this->trait('scavenger')]),
            $fed,
        ]);

        $game->attack->run(22, 1, 2);

        self::assertSame(1, $game->board()->animal(3)->blue());
    }

    public function testNoHungryScavengerMeansNoToken(): void
    {
        $game = $this->game([
            $this->carnivore(1, 22),
            new Animal(2, 33, 1),
            new Animal(3, 11, 1, red: 1, traits: [$this->trait('scavenger')]),
        ]);

        $game->attack->run(22, 1, 2);

        self::assertSame(['attack_started', 'animal_eaten'], $game->events->names());
    }

    // ---- scoring and draw

    public function testTraitsScoreOnePlusTheirFoodModifier(): void
    {
        $game = $this->game([
            $this->carnivore(1, 11),
            new Animal(2, 22, 1, traits: [$this->trait('poisonous'), $this->trait('scavenger')]),
        ]);

        $game->finalScore->run();

        self::assertSame(2 + 1 + 1, $game->scores->scores[11][0], 'animal 2, trait 1, Carnivorous +1');
        self::assertSame(2 + 1 + 1, $game->scores->scores[22][0], 'animal 2, two traits 1 each');
    }

    public function testTheLiveScoreCountsWhatIsOnTheTableNow(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->discards = [22 => [7]];
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1)], cards: $cards);

        $game->liveScore->run();

        self::assertSame([11 => [4, 0], 22 => [2, 1], 33 => [0, 0]], $game->scores->scores);
    }

    public function testAPlayerWhoLostEveryAnimalAndHasNoCardsDrawsSix(): void
    {
        $cards = InMemoryCardZones::withDeck(20);
        $cards->hands[11] = [];
        $cards->hands[22] = [];
        $cards->hands[33] = [];
        $game = new TestGame(
            new Board([11, 22], firstPlayerId: 11, animals: [$this->carnivore(1, 11), new Animal(2, 22, 1)]),
            $cards
        );
        $game->attack->run(11, 1, 2);

        $game->dealCards->run();

        self::assertSame(2, $cards->handCount(11), '1 + 1 animal');
        self::assertSame(6, $cards->handCount(22), 'no animals and no cards');
    }
}
