<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Burrowing;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Camouflage;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Carnivorous;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Communication;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Cooperation;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\FatTissue;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Grazing;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\HibernationAbility;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\HighBodyWeight;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Mimicry;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Parasite;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Piracy;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Poisonous;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Running;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Scavenger;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\SharpVision;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Swimming;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Symbiosis;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\TailLoss;

/**
 * Display names of traits for log messages. One literal clienttranslate() per name, so the
 * translation tool finds them. The client has its own list for buttons (src/ts/ui/TraitNames.ts).
 */
final class TraitNames
{
    public static function name(string $traitId): string
    {
        return match ($traitId) {
            Carnivorous::ID => clienttranslate('Carnivorous'),
            FatTissue::ID => clienttranslate('Fat Tissue'),
            HighBodyWeight::ID => clienttranslate('High Body Weight'),
            Burrowing::ID => clienttranslate('Burrowing'),
            SharpVision::ID => clienttranslate('Sharp Vision'),
            Camouflage::ID => clienttranslate('Camouflage'),
            Swimming::ID => clienttranslate('Swimming'),
            Running::ID => clienttranslate('Running'),
            Mimicry::ID => clienttranslate('Mimicry'),
            TailLoss::ID => clienttranslate('Tail Loss'),
            Poisonous::ID => clienttranslate('Poisonous'),
            Grazing::ID => clienttranslate('Grazing'),
            Piracy::ID => clienttranslate('Piracy'),
            Scavenger::ID => clienttranslate('Scavenger'),
            HibernationAbility::ID => clienttranslate('Hibernation Ability'),
            Parasite::ID => clienttranslate('Parasite'),
            Communication::ID => clienttranslate('Communication'),
            Cooperation::ID => clienttranslate('Cooperation'),
            Symbiosis::ID => clienttranslate('Symbiosis'),
            default => $traitId,
        };
    }
}
