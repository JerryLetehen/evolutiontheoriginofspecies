<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Placement;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\TraitDefinition;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\CommunicationShare;

final class Communication extends NoHooks
{
    public const ID = 'communication';

    public function definition(): TraitDefinition
    {
        return new TraitDefinition(self::ID, placement: Placement::OwnPair, unique: false);
    }

    public function foodShareRules(): array
    {
        return [new CommunicationShare()];
    }
}
