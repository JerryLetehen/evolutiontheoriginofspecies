<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

/** Which printed trait of a card is used. The bottom one is shown by turning the card 180 degrees. */
enum Face: string
{
    case Top = 'top';
    case Bottom = 'bottom';
}
