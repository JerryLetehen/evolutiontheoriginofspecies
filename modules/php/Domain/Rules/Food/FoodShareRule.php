<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

/** @see docs/spec/open-questions.md items 48, 49 */
interface FoodShareRule
{
    public function traitId(): string;

    /** May a link of this trait fire from an animal that got food in this chain? $gotRed: it got a red token. */
    public function triggeredBy(bool $gotRed): bool;

    /** A red token from the food bank (always 1), or blue tokens (as many as the animal got at once). */
    public function givesRed(): bool;
}
