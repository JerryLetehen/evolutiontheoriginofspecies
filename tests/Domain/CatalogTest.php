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

    public function testOnlyEnabledFacesArePlayable(): void
    {
        $catalog = BaseGame::catalog();

        self::assertSame('carnivorous', $catalog->playableTrait('poisonous__carnivorous', Face::Bottom));
        self::assertSame('poisonous', $catalog->playableTrait('poisonous__carnivorous', Face::Top));
        self::assertSame('hibernation_ability', $catalog->playableTrait('hibernation_ability__carnivorous', Face::Top));
        self::assertNull($catalog->playableTrait('parasite__fat_tissue', Face::Top), 'not enabled yet');
        self::assertNull($catalog->playableTrait('scavenger', Face::Bottom), 'no bottom trait');
    }

    public function testTheDeckHasTheRealSizeWithBlankFiller(): void
    {
        foreach ([2, 4, 5, 8] as $players) {
            $deck = (new DeckBuilder(BaseGame::catalog()))->build($players);

            self::assertSame(DeckSize::forPlayers($players), array_sum($deck));
        }
    }

    public function testTheDeckUsesOnlyCardsWithAnEnabledFace(): void
    {
        $deck = (new DeckBuilder(BaseGame::catalog()))->build(2);

        self::assertSame(4, $deck['poisonous__carnivorous']);
        self::assertSame(4, $deck['scavenger']);
        self::assertSame(4, $deck['hibernation_ability__carnivorous'], 'its bottom (Carnivorous) is enabled');
        self::assertSame(4, $deck['camouflage__fat_tissue'], 'its bottom (Fat Tissue) is enabled');
        self::assertSame(8, $deck['swimming']);
        self::assertSame(4, $deck['tail_loss']);
        self::assertSame(4, $deck['running']);
        self::assertSame(4, $deck['mimicry']);
        self::assertSame(4, $deck['piracy']);
        self::assertSame(4, $deck['grazing__fat_tissue']);
        $real = array_sum($deck) - ($deck[CardCatalog::BLANK] ?? 0);
        self::assertSame(84 - $real, $deck[CardCatalog::BLANK] ?? 0, 'blank fills the rest');
    }

    public function testTwoSetsDoubleEveryCard(): void
    {
        $deck = (new DeckBuilder(BaseGame::catalog()))->build(5);

        $oneSet = (new DeckBuilder(BaseGame::catalog()))->build(2);

        self::assertSame(8, $deck['scavenger']);
        self::assertSame(2 * ($oneSet[CardCatalog::BLANK] ?? 0), $deck[CardCatalog::BLANK] ?? 0);
    }
}
