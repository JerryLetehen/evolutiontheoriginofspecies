<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

/** What a defender picks to use a defense. The client draws the input from this, not from the trait id. */
enum ChoiceKind: string
{
    /** Just use it (Running). */
    case None = 'none';
    /** Pick another animal (Mimicry). */
    case Animal = 'animal';
    /** Pick a trait card of the attacked animal (Tail Loss). */
    case Trait = 'trait';
}
