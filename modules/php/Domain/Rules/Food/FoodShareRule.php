<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

/**
 * A pairwise trait that passes food on when one animal of the pair gets a token
 * (Communication, Cooperation). FoodChain runs these rules; it knows no trait id.
 */
interface FoodShareRule
{
    public function traitId(): string;

    /** Does a token of this kind (red from the food bank, or blue) make the link fire? */
    public function triggeredBy(bool $red): bool;

    /** The partner gets a red token from the food bank (true) or a blue token (false). */
    public function givesRed(): bool;

    /** Per original token, each animal gets at most one token from this trait (open-questions.md, item 49). */
    public function oncePerAnimal(): bool;
}
