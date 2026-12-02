<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Communication;

/**
 * Communication: when one animal of the pair gets a red token from the food bank, the other takes a
 * red token from the bank too. A partner that cannot take it leaves it in the bank (item 48).
 */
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
