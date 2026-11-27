<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

/** Where a trait card may be played. */
enum Placement: string
{
    case OwnAnimal = 'own_animal';
    case OpponentAnimal = 'opponent_animal';
    case OwnPair = 'own_pair';
}
