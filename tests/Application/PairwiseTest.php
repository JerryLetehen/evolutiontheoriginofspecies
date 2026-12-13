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
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\ShareMove;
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

    /** @return list<array{int, int, int}> [link card id, from animal, to animal] of every move the owner may pick */
    private function moves(TestGame $game): array
    {
        return array_map(
            static fn (ShareMove $m): array => [$m->linkCardId, $m->fromAnimalId, $m->toAnimalId],
            $game->shareFood->options(),
        );
    }

    /** @return list<int> blue tokens of the given animals */
    private function blue(TestGame $game, int ...$ids): array
    {
        return array_map(static fn (int $id): int => $game->board()->animal($id)->blue(), $ids);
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
        self::assertSame([[500, 1, 2], [501, 1, 3]], $this->moves($game));

        self::assertSame(TurnStep::Done, $game->shareFood->run(11, 501, 3));

        $board = $game->board();
        self::assertSame([1, 0, 1], [$board->animal(1)->red(), $board->animal(2)->red(), $board->animal(3)->red()]);
        self::assertSame(0, $board->foodBank);
        self::assertNull($board->share);
    }

    public function testWithEnoughTokensTheOwnerStillPicksTheOrder(): void
    {
        $game = $this->game($this->animals(3), [$this->link('communication', 1, 2), $this->link('communication', 1, 3)], foodBank: 3);

        self::assertTrue($game->takeFood->run(11, 1), 'two links can fire, so the owner picks (item 48)');
        self::assertSame(TurnStep::Done, $game->shareFood->run(11, 500, 2), 'the last link fires by itself');

        self::assertSame(0, $game->board()->foodBank);
    }

    public function testACommunicationRingEnds(): void
    {
        $links = [$this->link('communication', 1, 2), $this->link('communication', 2, 3), $this->link('communication', 3, 1)];
        $game = $this->game($this->animals(3), $links, foodBank: 10);

        self::assertTrue($game->takeFood->run(11, 1));
        self::assertSame([[500, 1, 2], [502, 1, 3]], $this->moves($game));
        self::assertSame(TurnStep::SharePick, $game->shareFood->run(11, 500, 2));
        self::assertSame([[501, 2, 3], [502, 1, 3]], $this->moves($game));
        self::assertSame(TurnStep::Done, $game->shareFood->run(11, 501, 3));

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
        self::assertSame(11, $game->shareFood->picker());
        self::assertSame([[500, 1, 2], [501, 1, 2]], $this->moves($game), 'Communication first, then Cooperation');
    }

    public function testCommunicationFirstTakesTheLastRedToken(): void
    {
        $game = $this->orderGame();
        $game->takeFood->run(11, 1);

        self::assertSame(TurnStep::Done, $game->shareFood->run(11, 500, 2));

        $board = $game->board();
        self::assertSame(0, $board->foodBank, 'the other player gets nothing');
        self::assertSame([1, 0], [$board->animal(2)->red(), $board->animal(2)->blue()]);
    }

    public function testCooperationFirstLeavesTheRedTokenInTheBank(): void
    {
        $game = $this->orderGame();
        $game->takeFood->run(11, 1);

        self::assertSame(TurnStep::Done, $game->shareFood->run(11, 501, 2));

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

    public function testAMoveThatIsNotOfferedIsRefused(): void
    {
        $game = $this->orderGame();
        $game->takeFood->run(11, 1);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::NO_SHARE));
        $game->shareFood->run(11, 500, 1);
    }

    public function testOnlyTheOwnerOfTheAnimalsPicks(): void
    {
        $game = $this->orderGame();
        $game->takeFood->run(11, 1);

        $this->expectExceptionObject(new RuleViolation(RuleViolation::NO_SHARE));
        $game->shareFood->run(22, 500, 2);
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

    /**
     * The owner's example (item 48): Cooperation A-B (500), A-C (501), B-C (502). Every animal needs 3,
     * so nobody gets full. Each link fires once, and the owner picks the order and the last direction.
     */
    private function triangle(): TestGame
    {
        $animals = [];
        foreach ([1, 2, 3] as $id) {
            $animals[] = new Animal($id, 11, $id, traits: [$this->trait('carnivorous', 2)]);
        }
        $animals[] = new Animal(9, 22, 1);
        $links = [$this->link('cooperation', 1, 2), $this->link('cooperation', 1, 3), $this->link('cooperation', 2, 3)];

        return $this->game($animals, $links, foodBank: 5);
    }

    public function testTheOwnersTriangleExample(): void
    {
        $game = $this->triangle();

        self::assertTrue($game->takeFood->run(11, 1));
        self::assertSame([[503, 1, 2], [504, 1, 3]], $this->moves($game));

        self::assertSame(TurnStep::SharePick, $game->shareFood->run(11, 503, 2));
        self::assertSame([[504, 1, 3], [505, 2, 3]], $this->moves($game), 'C gets food from A or from B');

        self::assertSame(TurnStep::SharePick, $game->shareFood->run(11, 504, 3));
        self::assertSame([[505, 2, 3], [505, 3, 2]], $this->moves($game), 'both ends have food: the owner picks the direction');

        self::assertSame(TurnStep::Done, $game->shareFood->run(11, 505, 2));
        self::assertSame([0, 2, 1], $this->blue($game, 1, 2, 3), 'B is linked twice, so it gets two tokens');
        self::assertNull($game->board()->share);
    }

    public function testATokenMayComeBackToTheFirstAnimal(): void
    {
        $game = $this->triangle();
        $game->takeFood->run(11, 1);

        $game->shareFood->run(11, 503, 2);
        $game->shareFood->run(11, 505, 3);
        self::assertSame([[504, 1, 3], [504, 3, 1]], $this->moves($game));
        $game->shareFood->run(11, 504, 1);

        self::assertSame([1, 1, 1], $this->blue($game, 1, 2, 3));
        self::assertSame(1, $game->board()->animal(1)->red());
    }

    /** The owner's example (item 49): C got 2 tokens, so C-D carries 2 to D. */
    public function testALinkCarriesAllTheAnimalGotInTheChain(): void
    {
        $animals = [];
        foreach ([1, 2, 3, 4] as $id) {
            $animals[] = new Animal($id, 11, $id, traits: [$this->trait('carnivorous', 2)]);   // needs 3
        }
        $animals[] = new Animal(9, 22, 1);
        $links = [$this->link('cooperation', 1, 2), $this->link('cooperation', 2, 3), $this->link('cooperation', 3, 4), $this->link('cooperation', 1, 3)];
        $game = $this->game($animals, $links, foodBank: 5);

        $game->takeFood->run(11, 1);
        $game->shareFood->run(11, 504, 2);   // A-B
        $game->shareFood->run(11, 507, 3);   // A-C
        self::assertSame(TurnStep::Done, $game->shareFood->run(11, 505, 3), 'B-C to C, then C-D fires by itself');

        self::assertSame([0, 1, 2, 2], $this->blue($game, 1, 2, 3, 4));
    }

    public function testAStarAsksEvenWhenTheOrderChangesNothing(): void
    {
        $game = $this->game($this->animals(3), [$this->link('cooperation', 1, 2), $this->link('cooperation', 1, 3)], foodBank: 5);

        self::assertTrue($game->takeFood->run(11, 1), 'two links can fire (item 48)');
        self::assertSame(TurnStep::Done, $game->shareFood->run(11, 501, 3));

        self::assertSame([1, 1], $this->blue($game, 2, 3));
    }

    public function testAChainNeedsNoPick(): void
    {
        $game = $this->game($this->animals(3), [$this->link('cooperation', 1, 2), $this->link('cooperation', 2, 3)], foodBank: 5);

        self::assertFalse($game->takeFood->run(11, 1));

        self::assertSame([1, 1], $this->blue($game, 2, 3));
    }

    public function testALinkToAFullAnimalDoesNotFire(): void
    {
        $animals = $this->animals(3);
        $animals[1] = new Animal(2, 11, 2, red: 1);   // FED, no fat
        $game = $this->game($animals, [$this->link('cooperation', 1, 2), $this->link('cooperation', 1, 3), $this->link('cooperation', 2, 3)], foodBank: 5);

        self::assertFalse($game->takeFood->run(11, 1), 'only A-C can fire');

        self::assertSame([0, 1], $this->blue($game, 2, 3));
        self::assertSame([[3, 'cooperation']], $this->shared($game));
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

    public function testAPartnerPassesOnOnlyWhatItGot(): void
    {
        $carnivore = new Animal(1, 11, 1, traits: [$this->trait('carnivorous', 1)]);   // needs 2
        $small = new Animal(2, 11, 2);                                                 // needs 1
        $big = new Animal(3, 11, 3, traits: [$this->trait('carnivorous', 1)]);         // needs 2
        $game = $this->game([$carnivore, $small, $big, new Animal(9, 22, 1)], [$this->link('cooperation', 1, 2), $this->link('cooperation', 2, 3)]);

        $game->attack->run(11, 1, 9);

        self::assertSame([1, 1], $this->blue($game, 2, 3), 'B takes 1 of the 2 tokens, so it passes 1 on (item 49)');
    }

    // ---- picks after an attack (item 48): the owner of the animals picks, even on another player's turn

    /** Player 22's carnivore 9 has Cooperation with 8 and with 7. Player 11's animal 1 is the target. */
    private function attackGame(array $targetTraits = [], array $more = [], array $moreLinks = []): TestGame
    {
        $carnivore = new Animal(9, 22, 1, traits: [$this->trait('carnivorous', 1)]);
        $animals = [new Animal(1, 11, 1, traits: $targetTraits), $carnivore, new Animal(8, 22, 2), new Animal(7, 22, 3), ...$more];
        $links = [$this->link('cooperation', 9, 8), $this->link('cooperation', 9, 7), ...$moreLinks];

        return $this->game($animals, $links);
    }

    public function testTheAttackerPicksAfterEating(): void
    {
        $game = $this->attackGame();

        self::assertNull($game->attack->run(22, 9, 1));
        self::assertSame(22, $game->shareFood->picker());
        self::assertSame([[501, 9, 8], [502, 9, 7]], $this->moves($game));

        self::assertSame(TurnStep::Done, $game->shareFood->run(22, 502, 7));
        self::assertSame([1, 1], $this->blue($game, 8, 7));
    }

    public function testTheAttackerPicksAfterTailLoss(): void
    {
        $tail = $this->trait('tail_loss');
        $fat = $this->trait('fat_tissue');
        $game = $this->attackGame([$tail, $fat]);
        self::assertSame(11, $game->attack->run(22, 9, 1), 'the defender picks the card to drop');

        self::assertNull($game->defend->run(11, 'tail_loss', $fat->cardId), 'the defender is done');
        self::assertSame(22, $game->shareFood->picker(), 'the attacker got 1 token and must pick');

        $game->shareFood->zombie(22);
        self::assertNull($game->board()->share);
        self::assertSame(1, $game->board()->animal(9)->blue());
    }

    public function testTheScavengerWaitsForTheAttackersPick(): void
    {
        $scavenger = new Animal(5, 11, 2, traits: [$this->trait('scavenger')]);
        $more = [$scavenger, new Animal(6, 11, 3), new Animal(4, 11, 4)];
        $game = $this->attackGame([], $more, [$this->link('cooperation', 5, 6), $this->link('cooperation', 5, 4)]);
        $game->attack->run(22, 9, 1);

        self::assertSame(22, $game->shareFood->picker());
        self::assertSame(0, $game->board()->animal(5)->food(), 'no Scavenger token yet');

        self::assertSame(TurnStep::SharePick, $game->shareFood->run(22, 504, 8));
        self::assertSame(11, $game->shareFood->picker(), 'now the Scavenger owner picks');
        self::assertSame(1, $game->board()->animal(5)->blue());

        self::assertSame(TurnStep::Done, $game->shareFood->run(11, 502, 4));
        self::assertSame([1, 1], $this->blue($game, 6, 4));
        self::assertNull($game->board()->share);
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
