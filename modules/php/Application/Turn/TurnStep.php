<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

/** Where the feeding turn goes after an action. The BGA state maps it to the next state. */
enum TurnStep
{
    /** The same player must pick how food is passed on (ShareFood). */
    case SharePick;
    /** The feeding turn goes on (after a free action). */
    case Continue;
    /** The feeding turn is over: the next player. */
    case Done;
}
