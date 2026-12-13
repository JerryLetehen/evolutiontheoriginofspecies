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

    public function triggeredBy(bool $gotRed): bool
    {
        return $gotRed;
    }

    public function givesRed(): bool
    {
        return true;
    }
}
