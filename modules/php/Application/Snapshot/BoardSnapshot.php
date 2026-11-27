<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Snapshot;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * The board as the client sees it (getAllDatas). The client rebuilds its view model from this
 * plus the notifications that follow, so keep it in step with the event payloads.
 */
final class BoardSnapshot
{
    /** @return array<string, mixed> */
    public static function of(Board $board): array
    {
        return [
            'turnNo' => $board->turnNo,
            'firstPlayerId' => $board->firstPlayerId,
            'foodBank' => $board->foodBank,
            'passed' => $board->passedPlayers(),
        ];
    }
}
