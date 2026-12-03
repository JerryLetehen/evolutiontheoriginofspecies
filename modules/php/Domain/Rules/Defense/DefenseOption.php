<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

final readonly class DefenseOption
{
    /** @param list<int> $choices */
    public function __construct(
        public string $traitId,
        public int $cardId,
        public ChoiceKind $kind,
        public array $choices,
    ) {
    }

    public function hasOneChoice(): bool
    {
        return count($this->choices) === 1;
    }
}
