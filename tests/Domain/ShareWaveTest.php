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
            queue: [[3, true], [4, false]],
            current: [1, true],
            remaining: [0, 1],
            active: 0,
            usedLinks: [501, 502],
            got: ['cooperation' => [1, 2]],
            choice: [503, 504],
            choiceKind: ShareWave::PICK_ANIMAL,
        );

        // JSON, like the BGA global.
        $back = ShareWave::fromArray(json_decode(json_encode($wave->toArray()), true));

        self::assertEquals($wave, $back);
    }

    public function testAnOrderPickWithNoActiveTraitSurvivesSaving(): void
    {
        $wave = new ShareWave(current: [1, true], remaining: [0, 1], choice: [0, 1], choiceKind: ShareWave::PICK_ORDER);

        $back = ShareWave::fromArray(json_decode(json_encode($wave->toArray()), true));

        self::assertEquals($wave, $back);
        self::assertNull($back->active);
    }
}
