<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

/** One card design (docs/spec/07-cards.md). The id is also the art file name. */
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
