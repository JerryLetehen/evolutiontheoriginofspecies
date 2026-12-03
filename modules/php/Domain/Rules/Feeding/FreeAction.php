<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/** @see docs/spec/open-questions.md item 35 */
interface FreeAction
{
    public function traitId(): string;

    public function available(Board $board, int $playerId): bool;
}
