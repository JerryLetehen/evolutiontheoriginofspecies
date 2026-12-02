<?php

declare(strict_types=1);

namespace Tests\Domain;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text\CardArtLocale;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text\TraitNames;
use PHPUnit\Framework\TestCase;

/**
 * Slice 9 localization check (docs/spec/08-localization.md). Scans the source, so a new string that the
 * translation tool cannot see, or a text in the rules code, fails here instead of in review.
 */
final class LocalizationTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    /** @return list<string> */
    private static function files(string $dir, string $ext): array
    {
        $out = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . '/' . $dir));
        foreach ($it as $file) {
            if ($file->isFile() && $file->getExtension() === $ext) {
                $out[] = $file->getPathname();
            }
        }
        sort($out);

        return $out;
    }

    public function testClienttranslateGetsOnlyLiteralStrings(): void
    {
        foreach (self::files('modules/php', 'php') as $file) {
            preg_match_all('/clienttranslate\(\s*([^\'"\s)])/', (string) file_get_contents($file), $m);
            self::assertSame([], $m[1], "$file: clienttranslate() needs a literal string, or gettext cannot find it");
        }
    }

    public function testClientUnderscoreGetsOnlyLiteralStrings(): void
    {
        foreach (self::files('src/ts', 'ts') as $file) {
            preg_match_all('/(?<![\w.])_\(\s*([^\'"\s)])/', (string) file_get_contents($file), $m);
            self::assertSame([], $m[1], "$file: _() needs a literal string");
        }
    }

    /** Rule 1: domain and application code never build player text. */
    public function testRulesCodeHasNoTranslatedText(): void
    {
        foreach ([...self::files('modules/php/Domain', 'php'), ...self::files('modules/php/Application', 'php')] as $file) {
            $code = (string) file_get_contents($file);
            self::assertStringNotContainsString('clienttranslate(', $code, $file);
            self::assertStringNotContainsString('_(\'', $code, $file);
        }
    }

    /** Every trait has a log name (PHP) and a button name (TS), so no trait id ever shows to players. */
    public function testEveryTraitHasANameOnBothSides(): void
    {
        $ts = (string) file_get_contents(self::ROOT . '/src/ts/ui/TraitNames.ts');
        foreach (BaseGame::traits() as $trait) {
            self::assertNotSame($trait->id, TraitNames::name($trait->id), "PHP name for {$trait->id}");
            self::assertStringContainsString("case '{$trait->id}': return _(", $ts, "TS name for {$trait->id}");
        }
    }

    /** No text typed straight into the client HTML: every visible word goes through _(). */
    public function testClientHtmlHasNoBareText(): void
    {
        foreach (self::files('src/ts', 'ts') as $file) {
            preg_match_all('/(?<=[a-z"\'\/])>\s*([A-Za-z][A-Za-z ,.!?\']{2,})\s*<(?=[\/a-z$])/', (string) file_get_contents($file), $m);
            self::assertSame([], $m[1], "$file: bare text in HTML");
        }
    }

    public function testCardArtLocaleFallsBackToEnglish(): void
    {
        self::assertSame('en', CardArtLocale::pick(null));
        self::assertSame('en', CardArtLocale::pick('xx'));
        self::assertSame('en', CardArtLocale::pick('en'));
    }

    /** A locale is listed only when its folder holds every card, so the client never needs a per-card fallback. */
    public function testEveryListedArtLocaleHasEveryCard(): void
    {
        $base = self::ROOT . '/img/cards/';
        if (!is_dir($base . CardArtLocale::FALLBACK)) {
            self::markTestSkipped('Card art is not in git (private). It is checked on machines that have it.');
        }
        self::assertFileExists($base . 'card_back.png');
        foreach (CardArtLocale::AVAILABLE as $locale) {
            foreach (BaseGame::cards() as $card) {
                self::assertFileExists("$base$locale/{$card->id}.png", "$locale art for {$card->id}");
            }
        }
    }
}
