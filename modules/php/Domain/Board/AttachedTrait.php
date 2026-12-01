<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Board;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;

/**
 * A trait card on an animal. cardType tells the client which art to draw, face which half.
 * foodModifier and fedWhenUsed are copied from the trait data when the animal is loaded.
 */
final class AttachedTrait
{
    public function __construct(
        public readonly int $cardId,
        public readonly string $cardType,
        public readonly string $traitId,
        public readonly Face $face,
        public readonly int $foodModifier = 0,
        public bool $used = false,
        /** Fat Tissue only: holds one yellow fat token. Stays between turns. */
        public bool $fat = false,
        /** Turn number of the last use, null if never used. Stays between turns (Hibernation). */
        public ?int $lastUsedTurn = null,
        /** The animal counts as FED while this trait is used this turn (Hibernation, from the trait data). */
        public readonly bool $fedWhenUsed = false,
    ) {
    }
}
