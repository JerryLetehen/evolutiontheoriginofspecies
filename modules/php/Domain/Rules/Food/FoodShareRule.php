<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

interface FoodShareRule
{
    public function traitId(): string;

    public function triggeredBy(bool $red): bool;

    public function givesRed(): bool;

    /** @see docs/spec/open-questions.md item 49 */
    public function oncePerAnimal(): bool;
}
