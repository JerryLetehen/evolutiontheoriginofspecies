<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

/** One move chosen for a player who left. The state class turns it into its own act* call. */
final readonly class ZombieMove
{
    public const PASS = 'pass';
    /** a = card id, b = place in the row */
    public const ANIMAL = 'animal';
    /** a = attacker id, b = target id */
    public const ATTACK = 'attack';
    /** a = animal id */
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
