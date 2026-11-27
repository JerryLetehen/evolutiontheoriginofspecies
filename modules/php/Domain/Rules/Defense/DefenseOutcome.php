<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

/** What a defense did. Values are analytics data (`defense_used.result`), so they never change. */
enum DefenseOutcome: string
{
    /** The attack failed. The attacker gets nothing. */
    case Escaped = 'escaped';
    /** The defense did not help. Other defenses may still be used. */
    case Failed = 'failed';
    /** The attack goes to another animal. */
    case Redirected = 'redirected';
    /** The animal lost a trait card and survives. The attacker gets a smaller reward. */
    case TraitDropped = 'trait_dropped';

    public function endsAttack(): bool
    {
        return $this === self::Escaped || $this === self::TraitDropped;
    }
}
