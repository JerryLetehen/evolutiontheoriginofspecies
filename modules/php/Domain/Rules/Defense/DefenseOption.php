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
        public bool $forced,
        public ChoiceKind $kind,
        public array $choices,
    ) {
    }

    /** A forced defense with one choice needs no player decision, so the game applies it. */
    public function isAutomatic(): bool
    {
        return $this->forced && count($this->choices) === 1;
    }
}
