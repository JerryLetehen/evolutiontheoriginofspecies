<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Cooperation;

/**
 * Cooperation: when one animal of the pair gets a red or blue token, the other gets 1 blue.
 * Blue tokens made from fat never come here (UseFat does not give food). Per original token, each
 * animal gets at most one Cooperation token (open-questions.md, items 5 and 49).
 */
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
