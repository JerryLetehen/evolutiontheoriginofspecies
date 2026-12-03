<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Communication;

/** @see docs/spec/open-questions.md item 48 */
final class CommunicationShare implements FoodShareRule
{
    public function traitId(): string
    {
        return Communication::ID;
    }

    public function triggeredBy(bool $red): bool
    {
        return $red;
    }

    public function givesRed(): bool
    {
        return true;
    }

    public function oncePerAnimal(): bool
    {
        return false;
    }
}
