<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text;

/**
 * Display names of traits for log messages. One literal clienttranslate() per name, so the
 * translation tool finds them. The client has its own list for buttons (src/ts/ui/TraitNames.ts).
 */
final class TraitNames
{
    public static function name(string $traitId): string
    {
        return match ($traitId) {
            'carnivorous' => clienttranslate('Carnivorous'),
            'fat_tissue' => clienttranslate('Fat Tissue'),
            'high_body_weight' => clienttranslate('High Body Weight'),
            'burrowing' => clienttranslate('Burrowing'),
            'sharp_vision' => clienttranslate('Sharp Vision'),
            'camouflage' => clienttranslate('Camouflage'),
            'swimming' => clienttranslate('Swimming'),
            'running' => clienttranslate('Running'),
            'mimicry' => clienttranslate('Mimicry'),
            'tail_loss' => clienttranslate('Tail Loss'),
            'poisonous' => clienttranslate('Poisonous'),
            'grazing' => clienttranslate('Grazing'),
            'piracy' => clienttranslate('Piracy'),
            'scavenger' => clienttranslate('Scavenger'),
            'hibernation_ability' => clienttranslate('Hibernation Ability'),
            'parasite' => clienttranslate('Parasite'),
            'communication' => clienttranslate('Communication'),
            'cooperation' => clienttranslate('Cooperation'),
            'symbiosis' => clienttranslate('Symbiosis'),
            default => $traitId,
        };
    }
}
