<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

/** One pairwise link that can fire now, in one direction. @see docs/spec/open-questions.md item 48 */
final readonly class ShareMove
{
    public function __construct(
        public int $linkCardId,
        public string $traitId,
        public int $fromAnimalId,
        public int $toAnimalId,
    ) {
    }
}
