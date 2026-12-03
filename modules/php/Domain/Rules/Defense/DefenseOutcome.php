<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

enum DefenseOutcome: string
{
    case Escaped = 'escaped';
    case Failed = 'failed';
    case Redirected = 'redirected';
    case TraitDropped = 'trait_dropped';

    public function endsAttack(): bool
    {
        return $this === self::Escaped || $this === self::TraitDropped;
    }
}
