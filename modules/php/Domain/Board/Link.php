<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Board;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use InvalidArgumentException;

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

    public function joins(int $a, int $b): bool
    {
        return $this->touches($a) && $this->touches($b);
    }
}
