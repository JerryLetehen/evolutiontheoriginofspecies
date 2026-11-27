<?php

declare(strict_types=1);

namespace Tests\Domain;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\AttachedTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\AttackRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Slice 4: who may attack whom (docs/spec/03-traits.md, attack pipeline step 2). */
final class TargetRulesTest extends TestCase
{
    private const MODIFIERS = ['carnivorous' => 1, 'high_body_weight' => 1];

    /** @param list<string> $traits */
    private static function animal(int $id, int $owner, array $traits, int $red = 0): Animal
    {
        $attached = [];
        foreach ($traits as $i => $traitId) {
            $attached[] = new AttachedTrait($id * 100 + $i, 'x', $traitId, Face::Top, self::MODIFIERS[$traitId] ?? 0);
        }

        return new Animal($id, $owner, $id, red: $red, traits: $attached);
    }

    /**
     * @param list<string> $attackerTraits without Carnivorous, which is always added
     * @param list<string> $targetTraits
     */
    private static function canAttack(array $attackerTraits, array $targetTraits, int $targetRed = 0): bool
    {
        $attacker = self::animal(1, 11, ['carnivorous', ...$attackerTraits]);
        $target = self::animal(2, 22, $targetTraits, $targetRed);
        $board = new Board([11, 22], animals: [$attacker, $target]);

        return (new AttackRule())->targets($board, $attacker) === [2];
    }

    /** @return array<string, array{list<string>, list<string>, bool}> */
    public static function cases(): array
    {
        return [
            'plain target' => [[], [], true],
            'camouflage, attacker cannot see' => [[], ['camouflage'], false],
            'camouflage, attacker has Sharp Vision' => [['sharp_vision'], ['camouflage'], true],
            'Sharp Vision alone changes nothing' => [['sharp_vision'], [], true],
            'swimmer, attacker on land' => [[], ['swimming'], false],
            'swimmer, swimming attacker' => [['swimming'], ['swimming'], true],
            'land animal, swimming attacker' => [['swimming'], [], false],
            'big target, small attacker' => [[], ['high_body_weight'], false],
            'big target, big attacker' => [['high_body_weight'], ['high_body_weight'], true],
            'small target, big attacker' => [['high_body_weight'], [], true],
            'hungry burrower' => [[], ['burrowing'], true],
            'camouflaged swimmer needs both' => [['sharp_vision'], ['camouflage', 'swimming'], false],
            'camouflaged swimmer, seeing swimmer' => [['sharp_vision', 'swimming'], ['camouflage', 'swimming'], true],
        ];
    }

    /**
     * @param list<string> $attackerTraits
     * @param list<string> $targetTraits
     */
    #[DataProvider('cases')]
    public function testTargetRules(array $attackerTraits, array $targetTraits, bool $allowed): void
    {
        self::assertSame($allowed, self::canAttack($attackerTraits, $targetTraits));
    }

    public function testAFedBurrowerCannotBeAttacked(): void
    {
        self::assertFalse(self::canAttack([], ['burrowing'], targetRed: 1));
    }

    public function testFatAloneDoesNotProtectABurrower(): void
    {
        $fat = new AttachedTrait(299, 'x', 'fat_tissue', Face::Bottom, 0, false, true);
        $burrower = new Animal(2, 22, 1, traits: [new AttachedTrait(298, 'x', 'burrowing', Face::Top), $fat]);
        $attacker = self::animal(1, 11, ['carnivorous']);
        $board = new Board([11, 22], animals: [$attacker, $burrower]);

        self::assertSame([2], (new AttackRule())->targets($board, $attacker));
    }

    public function testHighBodyWeightAddsOneFoodAndOneExtraPoint(): void
    {
        $animal = self::animal(1, 11, ['high_body_weight']);

        self::assertSame(2, $animal->foodNeed());
    }

    public function testAnAttackerWithNoLegalTargetHasNoAttack(): void
    {
        $attacker = self::animal(1, 11, ['carnivorous']);
        $board = new Board([11, 22], animals: [$attacker, self::animal(2, 22, ['camouflage'])]);

        self::assertSame([], (new AttackRule())->targets($board, $attacker));
    }
}
