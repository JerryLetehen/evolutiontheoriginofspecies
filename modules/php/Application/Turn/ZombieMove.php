<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

final readonly class ZombieMove
{
    public const PASS = 'pass';
    public const ANIMAL = 'animal';
    public const ATTACK = 'attack';
    public const TAKE_FOOD = 'take_food';

    public function __construct(
        public string $kind,
        public int $a = 0,
        public int $b = 0,
    ) {
    }

    public static function pass(): self
    {
        return new self(self::PASS);
    }
}
