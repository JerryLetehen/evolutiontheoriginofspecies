<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Board;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use InvalidArgumentException;

/**
 * A pairwise trait card between two animals of one player (Communication, Cooperation, Symbiosis).
 * For a directed trait (Symbiosis), animalA is the symbiont and animalB the protected animal.
 */
final readonly class Link
{
    public function __construct(
        public int $cardId,
        public string $cardType,
        public string $traitId,
        public Face $face,
        public int $animalA,
        public int $animalB,
    ) {
        if ($animalA === $animalB) {
            throw new InvalidArgumentException('A link needs two different animals');
        }
    }

    public function touches(int $animalId): bool
    {
        return $this->animalA === $animalId || $this->animalB === $animalId;
    }

    public function partnerOf(int $animalId): int
    {
        return match ($animalId) {
            $this->animalA => $this->animalB,
            $this->animalB => $this->animalA,
            default => throw new InvalidArgumentException("Animal $animalId is not in link {$this->cardId}"),
        };
    }

    /** Same two animals, in any direction. */
    public function joins(int $a, int $b): bool
    {
        return $this->touches($a) && $this->touches($b);
    }
}
