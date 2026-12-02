<?php

declare(strict_types=1);

namespace Tests\Domain;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\TraitModule;
use PHPUnit\Framework\TestCase;

/** Refactor R1 (docs/spec/refactor-list.md): one class per trait, no raw trait ids in rule code. */
final class TraitModulesTest extends TestCase
{
    private const RULE_DIRS = [
        __DIR__ . '/../../modules/php/Domain/Rules',
        __DIR__ . '/../../modules/php/Domain/Board',
    ];

    public function testEveryEnabledTraitHasOneModule(): void
    {
        $ids = array_map(static fn (TraitModule $m): string => $m->definition()->id, BaseGame::traitModules());

        self::assertSame(array_unique($ids), $ids, 'no trait has two modules');
        foreach (BaseGame::ENABLED_TRAITS as $traitId) {
            self::assertContains($traitId, $ids, "$traitId has a module");
        }
    }

    public function testModuleIdMatchesItsDefinition(): void
    {
        foreach (BaseGame::traitModules() as $module) {
            self::assertSame($module::ID, $module->definition()->id, $module::class);
        }
    }

    public function testRuleCodeHasNoTraitStringLiterals(): void
    {
        $ids = array_map(static fn (TraitModule $m): string => $m->definition()->id, BaseGame::traitModules());
        $pattern = "/'(" . implode('|', array_map('preg_quote', $ids)) . ")'/";

        foreach (self::RULE_DIRS as $dir) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                $code = (string) file_get_contents($file->getPathname());
                self::assertDoesNotMatchRegularExpression($pattern, $code, $file->getPathname() . ' uses <Trait>::ID');
            }
        }
    }
}
