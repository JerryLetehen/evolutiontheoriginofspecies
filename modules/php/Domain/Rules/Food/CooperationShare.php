<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Cooperation;

/** @see docs/spec/open-questions.md items 5, 49 */
final class CooperationShare implements FoodShareRule
{
    public function traitId(): string
    {
        return Cooperation::ID;
    }

    public function triggeredBy(bool $red): bool
    {
        return true;
    }

    public function givesRed(): bool
    {
        return false;
    }

    public function oncePerAnimal(): bool
    {
        return true;
    }
}
