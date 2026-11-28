<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

/** A defense the defender can use now. */
final readonly class DefenseOption
{
    /** @param list<int> $choices */
    public function __construct(
        public string $traitId,
        /** The defense trait card on the attacked animal. */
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
