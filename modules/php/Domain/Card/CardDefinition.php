<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

/** @see docs/spec/07-cards.md */
final readonly class CardDefinition
{
    public function __construct(
        public string $id,
        public ?string $top,
        public ?string $bottom,
        public int $copies,
    ) {
    }

    public function traitAt(Face $face): ?string
    {
        return $face === Face::Top ? $this->top : $this->bottom;
    }
}
