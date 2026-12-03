<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

enum TurnStep
{
    case SharePick;
    case Continue;
    case Done;
}
