<?php

declare(strict_types=1);

namespace Tests\Domain;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\ShareWave;
use PHPUnit\Framework\TestCase;

/** The wave is saved in a BGA global between requests, so it must survive toArray / fromArray. */
final class ShareWaveTest extends TestCase
{
    public function testAWaitingWaveSurvivesSaving(): void
    {
        $wave = new ShareWave(
            ownerId: 11,
            fed: [3 => [2, false], 1 => [1, true]],
            usedLinks: [501, 502],
            afterFreeAction: true,
            afterEatBy: 22,
        );

        // JSON, like the BGA global.
        $back = ShareWave::fromArray(json_decode(json_encode($wave->toArray()), true));

        self::assertEquals($wave, $back);
    }

    public function testAnAnimalCarriesTheMostItGotAtOnce(): void
    {
        $wave = ShareWave::start(11, 1, 2, false);
        $wave->feed(1, 1, true);

        self::assertSame(2, $wave->carry(1));
        self::assertTrue($wave->gotRed(1));
        self::assertFalse($wave->hasFood(2));
    }
}
