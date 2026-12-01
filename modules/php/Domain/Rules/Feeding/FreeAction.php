<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * A feeding action that does not end the feeding turn (Grazing, Piracy, Hibernation; open-questions.md,
 * item 35). FeedingOptions asks every free action whether the player still has something to do.
 */
interface FreeAction
{
    /** The trait id that gives the action. */
    public function traitId(): string;

    public function available(Board $board, int $playerId): bool;
}
