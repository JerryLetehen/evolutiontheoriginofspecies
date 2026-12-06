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

/** Slice 2: Fat Tissue storage, manual and automatic use, attacks and Scavenger with fat. */
final class FatTissueTest extends TestCase
{
    private int $nextCard = 700;

    private function fatTissue(bool $full = false): AttachedTrait
    {
        return new AttachedTrait($this->nextCard++, 'camouflage__fat_tissue', 'fat_tissue', Face::Bottom, 0, false, $full);
    }

    private function carnivorous(): AttachedTrait
    {
        return new AttachedTrait($this->nextCard++, 'poisonous__carnivorous', 'carnivorous', Face::Bottom, 1);
    }

    /** @param list<Animal> $animals */
    private function game(array $animals, int $foodBank = 0, ?InMemoryCardZones $cards = null): TestGame
    {
        $board = new Board([11, 22], firstPlayerId: 11, foodBank: $foodBank, animals: $animals);
        $board->beginPhase();

        return new TestGame($board, $cards ?? new InMemoryCardZones([]));
    }

    public function testAnAnimalCanHaveSeveralFatTissues(): void
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'grazing__fat_tissue';
        $game = $this->game([new Animal(1, 11, 1, traits: [$this->fatTissue()])], cards: $cards);

        $game->playTrait->run(11, 70, 1, Face::Bottom);

        self::assertSame(2, $game->board()->animal(1)->freeFatSlots());
    }

    public function testAFedAnimalStoresARedTokenAsFat(): void
    {
        $game = $this->game([new Animal(1, 11, 1, red: 1, traits: [$this->fatTissue()])], foodBank: 2);

        self::assertSame([1], $game->takeFood->options(11), 'optional, because the animal is fed');
        self::assertFalse($game->takeFood->mustTake(11));
        $game->takeFood->run(11, 1);

        $animal = $game->board()->animal(1);
        self::assertSame(1, $animal->red());
        self::assertSame(1, $animal->fatTokens());
        self::assertSame([], $game->takeFood->options(11), 'fat is full');
        self::assertTrue($game->events->events[0]->data()['to_fat']);
    }

    public function testFatStaysAfterTheDrawButFoodIsRemoved(): void
    {
        $game = $this->game([new Animal(1, 11, 1, red: 1, traits: [$this->fatTissue(full: true)])]);

        $game->dealCards->run();

        self::assertSame(0, $game->board()->animal(1)->food());
        self::assertSame(1, $game->board()->animal(1)->fatTokens());
    }

    public function testUsingFatTurnsItIntoBlueTokens(): void
    {
        $animal = new Animal(1, 11, 1, traits: [$this->carnivorous(), $this->fatTissue(true), $this->fatTissue(true), $this->fatTissue(true)]);
        $game = $this->game([$animal], foodBank: 5);

        self::assertSame([1 => 2], $game->useFat->options(11), 'needs 2, has 3: at most 2');
        $game->useFat->run(11, 1, 2);

        $after = $game->board()->animal(1);
        self::assertSame(2, $after->blue());
        self::assertSame(1, $after->fatTokens());
        self::assertTrue($after->isFed());
        self::assertSame(5, $game->board()->foodBank, 'instead of taking a red token');
    }

    public function testFatCannotBeUsedBeyondWhatTheAnimalNeeds(): void
    {
        $game = $this->game([new Animal(1, 11, 1, traits: [$this->fatTissue(true), $this->fatTissue(true)])]);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::FAT_NOT_ALLOWED));
        $game->useFat->run(11, 1, 2);
    }

    public function testTheEndOfThePhaseLetsAHungryAnimalEatJustTheFatItNeeds(): void
    {
        $game = $this->game([new Animal(1, 11, 1, traits: [$this->fatTissue(true), $this->fatTissue(true)])]);

        self::assertNull($game->nextActor->run(Phase::Feeding));

        $animal = $game->board()->animal(1);
        self::assertTrue($animal->isFed());
        self::assertSame(1, $animal->fatTokens());
        self::assertSame(['player_passed', 'player_passed', 'fat_used'], $game->events->names());
        self::assertTrue($game->events->events[2]->data()['auto']);
    }

    public function testNotEnoughFatIsNotUsedAndTheAnimalStaysHungry(): void
    {
        $game = $this->game([new Animal(1, 11, 1, traits: [$this->carnivorous(), $this->fatTissue(true)])]);

        self::assertNull($game->nextActor->run(Phase::Feeding));

        self::assertSame(1, $game->board()->animal(1)->fatTokens());
        self::assertFalse($game->board()->animal(1)->isFed());
    }

    public function testSkippingWithAnOptionalAttackLeftStillUsesFatAtTheEndOfThePhase(): void
    {
        $game = $this->game([
            new Animal(1, 11, 1, traits: [$this->carnivorous()]),
            new Animal(2, 11, 2, traits: [$this->fatTissue(true)]),
            new Animal(3, 22, 1),
        ]);
        self::assertNotSame([], $game->attack->options(11));
        self::assertSame(11, $game->nextActor->run(Phase::Feeding));
        self::assertFalse($game->board()->animal(2)->isFed(), 'not before the phase ends');

        $game->passFeeding->endTurn(11);
        self::assertNull($game->nextActor->run(Phase::Feeding), 'everybody left skipped');

        self::assertTrue($game->board()->animal(2)->isFed());
    }

    public function testAPlayerWhoseOnlyMoveIsFatIsPassedAndTheFatIsUsed(): void
    {
        $game = $this->game([
            new Animal(1, 11, 1, traits: [$this->fatTissue(true)]),
            new Animal(2, 22, 1),
        ]);

        // The bank is empty: nobody has a move that keeps them in. Both are passed, 11's animal eats its fat.
        self::assertNull($game->nextActor->run(Phase::Feeding));

        self::assertTrue($game->board()->animal(1)->isFed());
        self::assertSame(['player_passed', 'player_passed', 'fat_used'], $game->events->names());
    }

    public function testExtinctionNeverUsesFat(): void
    {
        $game = $this->game([new Animal(1, 11, 1, traits: [$this->fatTissue(true)])]);

        $game->runExtinction->run();

        self::assertFalse($game->board()->hasAnimal(1));
    }

    public function testAFedCarnivorousWithEmptyFatCanAttackAndStoresTheReward(): void
    {
        $attacker = new Animal(1, 11, 1, red: 2, traits: [$this->carnivorous(), $this->fatTissue()]);
        $game = $this->game([$attacker, new Animal(2, 22, 1)]);

        self::assertSame([1 => [2]], $game->attack->options(11));
        $game->attack->run(11, 1, 2);

        $after = $game->board()->animal(1);
        self::assertSame(0, $after->blue());
        self::assertSame(1, $after->fatTokens());
        $data = $game->events->events[1]->data();
        self::assertSame([0, 1, 1], [$data['blue_gained'], $data['fat_gained'], $data['blue_lost']]);
    }

    public function testAFedCarnivorousWithFullFatCannotAttack(): void
    {
        $attacker = new Animal(1, 11, 1, red: 2, traits: [$this->carnivorous(), $this->fatTissue(true)]);
        $game = $this->game([$attacker, new Animal(2, 22, 1)]);

        self::assertSame([], $game->attack->options(11));
    }

    public function testAFedScavengerWithEmptyFatTakesTheTokenAsFat(): void
    {
        $scavenger = new AttachedTrait($this->nextCard++, 'scavenger', 'scavenger', Face::Top);
        $game = $this->game([
            new Animal(1, 11, 1, traits: [$this->carnivorous()]),
            new Animal(2, 22, 1),
            new Animal(3, 22, 2, red: 1, traits: [$scavenger, $this->fatTissue()]),
        ]);

        $game->attack->run(11, 1, 2);

        self::assertSame(1, $game->board()->animal(3)->fatTokens());
        self::assertTrue($game->events->events[2]->data()['to_fat']);
    }

    public function testFoodIsForcedOnlyWhileAnUnfedAnimalCanTakeIt(): void
    {
        $game = $this->game([
            new Animal(1, 11, 1, red: 1, traits: [$this->fatTissue()]),
            new Animal(2, 11, 2),
        ], foodBank: 3);

        self::assertTrue($game->takeFood->mustTake(11));
        self::assertSame([2], $game->takeFood->hungryOptions(11));
        $game->takeFood->run(11, 2);
        self::assertFalse($game->takeFood->mustTake(11), 'only the optional fat take is left');
    }
}
