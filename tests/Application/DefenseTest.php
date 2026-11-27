<?php

declare(strict_types=1);

namespace Tests\Application;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\AttachedTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryCardZones;
use Tests\Support\TestGame;

/** Slice 5: Running, Tail Loss, Mimicry and the AttackResponse flow (docs/spec/06-testing.md). */
final class DefenseTest extends TestCase
{
    private int $nextCard = 500;

    private function trait(string $traitId, int $foodModifier = 0): AttachedTrait
    {
        return new AttachedTrait($this->nextCard++, 'x', $traitId, Face::Top, $foodModifier);
    }

    private function carnivore(int $id, int $owner, int $position = 1): Animal
    {
        return new Animal($id, $owner, $position, traits: [$this->trait('carnivorous', 1)]);
    }

    /**
     * @param list<Animal> $animals
     * @param list<int>    $rolls Running rolls
     */
    private function game(array $animals, array $rolls = [], ?InMemoryCardZones $cards = null): TestGame
    {
        return new TestGame(
            new Board([11, 22], firstPlayerId: 11, animals: $animals),
            $cards ?? new InMemoryCardZones([]),
            defenseDice: $rolls,
        );
    }

    /** @return list<string> results of the defense_used events */
    private function results(TestGame $game): array
    {
        $out = [];
        foreach ($game->events->events as $event) {
            if ($event->name() === 'defense_used') {
                $out[] = $event->data()['result'];
            }
        }

        return $out;
    }

    // ---- no defense

    public function testWithoutDefensesTheAttackDoesNotWait(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1)]);

        self::assertNull($game->attack->run(11, 1, 2));
        self::assertFalse($game->board()->hasAnimal(2));
        self::assertNull($game->board()->attack);
        self::assertSame(['attack_started', 'animal_eaten'], $game->events->names());
    }

    // ---- Running

    public function testRunningWaitsForTheDefender(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$this->trait('running')])]);

        self::assertSame(22, $game->attack->run(11, 1, 2));
        $options = $game->defend->options();
        self::assertTrue($options['canDecline']);
        self::assertSame(['running'], array_map(static fn ($o): string => $o->traitId, $options['defenses']));
        self::assertTrue($game->board()->animal(1)->trait('carnivorous')->used, 'used whatever the result');
    }

    public function testRunningOnFourOrMoreEscapes(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$this->trait('running')])], rolls: [4]);
        $game->attack->run(11, 1, 2);

        self::assertNull($game->defend->run(22, 'running', 0));

        $board = $game->board();
        self::assertTrue($board->hasAnimal(2));
        self::assertSame(0, $board->animal(1)->food(), 'the attacker gets nothing');
        self::assertNull($board->attack);
        self::assertSame(['escaped'], $this->results($game));
        self::assertSame([], $game->attack->options(11), 'no second attack this turn');
    }

    public function testRunningOnThreeOrLessFailsAndTheAnimalIsEaten(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$this->trait('running')])], rolls: [3]);
        $game->attack->run(11, 1, 2);

        self::assertNull($game->defend->run(22, 'running', 0), 'no defense left, so no second question');

        self::assertFalse($game->board()->hasAnimal(2));
        self::assertSame(['attack_started', 'defense_used', 'animal_eaten'], $game->events->names());
        self::assertSame(3, $game->events->events[1]->data()['roll']);
    }

    public function testDecliningMeansTheAnimalIsEaten(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$this->trait('running')])]);
        $game->attack->run(11, 1, 2);

        $game->defend->decline(22);

        self::assertFalse($game->board()->hasAnimal(2));
        self::assertSame(2, $game->board()->animal(1)->blue());
    }

    public function testOnlyTheDefenderMayAnswer(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$this->trait('running')])]);
        $game->attack->run(11, 1, 2);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::NOT_DEFENDER));
        $game->defend->decline(11);
    }

    public function testAnUnknownDefenseIsRefused(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$this->trait('running')])]);
        $game->attack->run(11, 1, 2);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::DEFENSE_NOT_ALLOWED));
        $game->defend->run(22, 'tail_loss', 0);
    }

    // ---- Tail Loss

    public function testTailLossDropsTheChosenTraitAndGivesOneBlue(): void
    {
        $cards = new InMemoryCardZones([]);
        $tail = $this->trait('tail_loss');
        $fat = $this->trait('fat_tissue');
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$tail, $fat])], cards: $cards);
        $game->attack->run(11, 1, 2);

        self::assertSame([$tail->cardId, $fat->cardId], $game->defend->options()['defenses'][0]->choices);
        self::assertNull($game->defend->run(22, 'tail_loss', $fat->cardId));

        $board = $game->board();
        self::assertTrue($board->hasAnimal(2));
        self::assertSame(['tail_loss'], array_map(static fn ($t): string => $t->traitId, $board->animal(2)->traits()));
        self::assertSame(1, $board->animal(1)->blue());
        self::assertSame([$fat->cardId], $cards->discards[22]);
        $data = $game->events->events[1]->data();
        self::assertSame(['trait_dropped', $fat->cardId, 'fat_tissue', 1], [$data['result'], $data['dropped_card_id'], $data['dropped_trait_id'], $data['blue_gained']]);
    }

    public function testTailLossMayDropItself(): void
    {
        $tail = $this->trait('tail_loss');
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$tail])]);
        $game->attack->run(11, 1, 2);

        $game->defend->run(22, 'tail_loss', $tail->cardId);

        self::assertSame([], $game->board()->animal(2)->traits());
        self::assertFalse($game->events->events[1]->data()['card_used']);
    }

    public function testDroppingAFoodTraitLowersTheFoodNeed(): void
    {
        $tail = $this->trait('tail_loss');
        $carnivorous = $this->trait('carnivorous', 1);
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$tail, $carnivorous])]);
        $game->attack->run(11, 1, 2);

        $game->defend->run(22, 'tail_loss', $carnivorous->cardId);

        self::assertSame(1, $game->events->events[1]->data()['food_need']);
    }

    public function testTheTailLossTokenIsLostWhenTheAttackerCannotTakeIt(): void
    {
        $attacker = new Animal(1, 11, 1, red: 2, traits: [$this->trait('carnivorous', 1), $this->trait('fat_tissue')]);
        $tail = $this->trait('tail_loss');
        $game = $this->game([$attacker, new Animal(2, 22, 1, traits: [$tail])]);
        $game->attack->run(11, 1, 2);

        $game->defend->run(22, 'tail_loss', $tail->cardId);

        self::assertSame(1, $game->board()->animal(1)->fatTokens(), 'FED with empty fat: the token is fat');
    }

    public function testAfterAFailedRunningTailLossIsStillOffered(): void
    {
        $tail = $this->trait('tail_loss');
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$this->trait('running'), $tail])], rolls: [1]);
        $game->attack->run(11, 1, 2);
        self::assertCount(2, $game->defend->options()['defenses'], 'the owner picks the order');

        self::assertSame(22, $game->defend->run(22, 'running', 0));

        self::assertSame(['tail_loss'], array_map(static fn ($o): string => $o->traitId, $game->defend->options()['defenses']));
        $game->defend->run(22, 'tail_loss', $tail->cardId);
        self::assertTrue($game->board()->hasAnimal(2));
        self::assertSame(['failed', 'trait_dropped'], $this->results($game));
    }

    // ---- Mimicry

    public function testMimicryWithOneLegalAnimalRedirectsWithoutAsking(): void
    {
        $game = $this->game([
            $this->carnivore(1, 11),
            new Animal(2, 22, 1, traits: [$this->trait('mimicry')]),
            new Animal(3, 22, 2),
        ]);

        self::assertNull($game->attack->run(11, 1, 2));

        $board = $game->board();
        self::assertTrue($board->hasAnimal(2));
        self::assertFalse($board->hasAnimal(3));
        self::assertTrue($board->animal(2)->trait('mimicry')->used);
        self::assertSame(['attack_started', 'defense_used', 'animal_eaten'], $game->events->names());
        self::assertSame(3, $game->events->events[1]->data()['new_target_id']);
        self::assertTrue($game->events->events[1]->data()['card_used']);
    }

    public function testMimicryWithManyAnimalsIsForcedAndTheOwnerPicks(): void
    {
        $game = $this->game([
            $this->carnivore(1, 11),
            new Animal(2, 22, 1, traits: [$this->trait('mimicry')]),
            new Animal(3, 22, 2),
            new Animal(4, 22, 3),
        ]);

        self::assertSame(22, $game->attack->run(11, 1, 2));
        $options = $game->defend->options();
        self::assertFalse($options['canDecline']);
        self::assertSame([3, 4], $options['defenses'][0]->choices);

        $game->defend->run(22, 'mimicry', 4);

        self::assertFalse($game->board()->hasAnimal(4));
        self::assertTrue($game->board()->hasAnimal(3));
    }

    public function testForcedMimicryCannotBeDeclined(): void
    {
        $game = $this->game([
            $this->carnivore(1, 11),
            new Animal(2, 22, 1, traits: [$this->trait('mimicry')]),
            new Animal(3, 22, 2),
            new Animal(4, 22, 3),
        ]);
        $game->attack->run(11, 1, 2);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::DEFENSE_REQUIRED));
        $game->defend->decline(22);
    }

    public function testMimicryWithNoLegalAnimalStaysAndIsNotUsedUp(): void
    {
        $game = $this->game([
            $this->carnivore(1, 11),
            new Animal(2, 22, 1, traits: [$this->trait('mimicry'), $this->trait('running')]),
            new Animal(3, 22, 2, traits: [$this->trait('camouflage')]),
        ], rolls: [6]);

        self::assertSame(22, $game->attack->run(11, 1, 2), 'Running is next');
        $game->defend->run(22, 'running', 0);

        self::assertFalse($game->board()->animal(2)->trait('mimicry')->used);
    }

    public function testASecondAttackOnAUsedMimicryIsNotRedirected(): void
    {
        $game = $this->game([
            $this->carnivore(1, 11, 1),
            $this->carnivore(5, 11, 2),
            new Animal(2, 22, 1, traits: [$this->trait('mimicry'), $this->trait('tail_loss')]),
            new Animal(3, 22, 2, traits: [$this->trait('running')]),
        ], rolls: [5]);
        $game->attack->run(11, 1, 2);            // redirected to 3, Running asks
        $game->defend->run(22, 'running', 0);    // 3 escapes

        self::assertSame(22, $game->attack->run(11, 5, 2));

        self::assertSame(['tail_loss'], array_map(static fn ($o): string => $o->traitId, $game->defend->options()['defenses']));
    }

    public function testTwoMimicryAnimalsBounceOnceAndTheFirstIsEaten(): void
    {
        $game = $this->game([
            $this->carnivore(1, 11),
            new Animal(2, 22, 1, traits: [$this->trait('mimicry')]),
            new Animal(3, 22, 2, traits: [$this->trait('mimicry')]),
        ]);

        self::assertNull($game->attack->run(11, 1, 2));

        self::assertFalse($game->board()->hasAnimal(2), 'A to B, B back to A, A is eaten');
        self::assertTrue($game->board()->hasAnimal(3));
        self::assertSame(['redirected', 'redirected'], $this->results($game));
    }

    public function testMimicryComesBeforeRunning(): void
    {
        $game = $this->game([
            $this->carnivore(1, 11),
            new Animal(2, 22, 1, traits: [$this->trait('running'), $this->trait('mimicry')]),
            new Animal(3, 22, 2),
        ]);

        self::assertNull($game->attack->run(11, 1, 2), 'no Running question: the attack went to 3');

        self::assertFalse($game->board()->hasAnimal(3));
    }

    public function testMimicryNeverSendsTheAttackToTheAttacker(): void
    {
        $game = $this->game([
            $this->carnivore(1, 11, 1),
            new Animal(2, 11, 2, traits: [$this->trait('mimicry')]),
        ]);

        self::assertNull($game->attack->run(11, 1, 2));

        self::assertFalse($game->board()->hasAnimal(2), 'no other legal animal: Mimicry does nothing');
        self::assertTrue($game->board()->hasAnimal(1));
    }

    // ---- zombie

    public function testAZombieDefenderUsesForcedMimicryWithTheFirstAnimal(): void
    {
        $game = $this->game([
            $this->carnivore(1, 11),
            new Animal(2, 22, 1, traits: [$this->trait('mimicry')]),
            new Animal(3, 22, 2),
            new Animal(4, 22, 3),
        ]);
        $game->attack->run(11, 1, 2);

        self::assertNull($game->defend->zombie(22));

        self::assertFalse($game->board()->hasAnimal(3));
    }

    public function testAZombieDefenderUsesNoOptionalDefense(): void
    {
        $game = $this->game([$this->carnivore(1, 11), new Animal(2, 22, 1, traits: [$this->trait('running'), $this->trait('tail_loss')])]);
        $game->attack->run(11, 1, 2);

        self::assertNull($game->defend->zombie(22));

        self::assertFalse($game->board()->hasAnimal(2));
    }
}
