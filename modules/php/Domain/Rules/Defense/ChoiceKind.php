<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

enum ChoiceKind: string
{
    case None = 'none';
    case Animal = 'animal';
    case Trait = 'trait';
}
