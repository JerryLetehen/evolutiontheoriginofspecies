<?php

declare(strict_types=1);

namespace Tests\Domain;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\CardCatalog;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\DeckBuilder;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\DeckSize;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use PHPUnit\Framework\TestCase;

final class CatalogTest extends TestCase
{
    public function testOneSetHas84CardsIn20Designs(): void
    {
        $cards = BaseGame::cards();

        self::assertCount(20, $cards);
        self::assertSame(84, array_sum(array_map(static fn ($c): int => $c->copies, $cards)));
    }

    public function testEveryCardHasArt(): void
    {
        $dir = __DIR__ . '/../../img/cards/en/';
        if (!is_dir($dir)) {
            self::markTestSkipped('Card art is not in git (private). It is checked on machines that have it.');
        }
        foreach (BaseGame::cards() as $card) {
            self::assertFileExists($dir . $card->id . '.png', "art for {$card->id}");
        }
    }

    public function testEveryTraitIsSwitchedOn(): void
    {
        $catalog = BaseGame::catalog();

        foreach (BaseGame::traits() as $trait) {
            self::assertTrue($catalog->isEnabled($trait->id), "{$trait->id} is on");
        }
        self::assertSame('parasite', $catalog->playableTrait('parasite__fat_tissue', Face::Top));
        self::assertNull($catalog->playableTrait('scavenger', Face::Bottom), 'no bottom trait');
    }

    /** Deck-size guard (slice 8): the real cards make the whole deck, no filler. */
    public function testTheDeckIsExactlyTheRealCards(): void
    {
        foreach ([2, 3, 4, 5, 6, 7, 8] as $players) {
            $deck = (new DeckBuilder(BaseGame::catalog()))->build($players);

            self::assertSame(DeckSize::forPlayers($players), array_sum($deck));
            self::assertArrayNotHasKey(CardCatalog::BLANK, $deck, 'no filler');
            self::assertCount(20, $deck, 'all 20 designs');
        }
    }

    public function testTwoSetsDoubleEveryCard(): void
    {
        $one = (new DeckBuilder(BaseGame::catalog()))->build(4);
        $two = (new DeckBuilder(BaseGame::catalog()))->build(5);

        foreach ($one as $cardId => $copies) {
            self::assertSame(2 * $copies, $two[$cardId], $cardId);
        }
    }

    public function testHalfDeckHalvesEveryCardForTwoPlayers(): void
    {
        $builder = new DeckBuilder(BaseGame::catalog());
        $full = $builder->build(2);
        $half = $builder->build(2, true);

        self::assertSame(42, array_sum($half));
        self::assertSame(42, DeckSize::forPlayers(2, true));
        foreach ($full as $cardId => $copies) {
            self::assertSame($copies / 2, $half[$cardId], $cardId);
        }
    }

    public function testHalfDeckIsRefusedForOtherPlayerCounts(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new DeckBuilder(BaseGame::catalog()))->build(3, true);
    }

    public function testADeckWithMissingCardsIsRefused(): void
    {
        $traits = array_values(array_filter(BaseGame::ENABLED_TRAITS, static fn (string $t): bool => $t !== 'running'));
        $catalog = new CardCatalog(BaseGame::cards(), BaseGame::traits(), $traits);

        $this->expectException(\LogicException::class);
        (new DeckBuilder($catalog))->build(2);
    }
}
