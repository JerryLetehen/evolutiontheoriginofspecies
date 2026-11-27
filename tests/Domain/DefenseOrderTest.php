<?php

declare(strict_types=1);

namespace Tests\Domain;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\AttackRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\DefenseRule;
use PHPUnit\Framework\TestCase;
use Tests\Support\FixedDice;

/** docs/spec/05-architecture.md, Defense order: every defense is listed exactly once. */
final class DefenseOrderTest extends TestCase
{
    public function testEveryDefenseRuleIsListedExactlyOnce(): void
    {
        $ruleIds = array_map(
            static fn (DefenseRule $r): string => $r->traitId(),
            BaseGame::defenseRules(new AttackRule(), new FixedDice([])),
        );
        $listed = BaseGame::defenseOrder()->all();

        sort($ruleIds);
        $sortedListed = $listed;
        sort($sortedListed);
        self::assertSame($ruleIds, $sortedListed);
        self::assertSame(array_unique($listed), $listed, 'no trait twice');
    }

    public function testMimicryIsForcedAndFirst(): void
    {
        self::assertSame(['mimicry'], BaseGame::defenseOrder()->forced);
    }

    public function testEveryDefenseIsAKnownTrait(): void
    {
        $catalog = BaseGame::catalog();
        foreach (BaseGame::defenseOrder()->all() as $traitId) {
            self::assertSame($traitId, $catalog->trait($traitId)->id);
        }
    }
}
