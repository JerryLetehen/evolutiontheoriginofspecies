<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Board;

/** @see docs/spec/02-game-loop.md */
enum Phase: string
{
    case Development = 'development';
    case Feeding = 'feeding';
}
