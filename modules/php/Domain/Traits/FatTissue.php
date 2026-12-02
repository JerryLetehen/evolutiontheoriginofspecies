<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;

final class FatTissue extends NoHooks
{
    public const ID = 'fat_tissue';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID, unique: false);
    }
}
