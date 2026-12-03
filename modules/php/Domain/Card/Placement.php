<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

enum Placement: string
{
    case OwnAnimal = 'own_animal';
    case OpponentAnimal = 'opponent_animal';
    case OwnPair = 'own_pair';
}
