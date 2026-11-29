<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

/**
 * Communication: when one animal of the pair gets a red token from the food bank, the other takes a
 * red token from the bank too. A partner that cannot take it leaves it in the bank (item 48).
 */
final class CommunicationShare implements FoodShareRule
{
    public const ID = 'communication';

    public function traitId(): string
    {
        return self::ID;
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
