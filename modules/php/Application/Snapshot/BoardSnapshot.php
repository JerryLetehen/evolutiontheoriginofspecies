<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Snapshot;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\AttachedTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * The public board as the client sees it (getAllDatas). The client rebuilds its view model from
 * this plus the notifications that follow, so keep it in step with the event payloads.
 * Hidden information (hands, deck order, animal card fronts) never goes in here.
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
            'lastTurn' => $board->lastTurn,
            'animals' => array_map(self::animal(...), $board->animals()),
            'poisoned' => $board->poisonedAnimals(),
        ];
    }

    /** @return array<string, mixed> */
    private static function animal(Animal $a): array
    {
        return [
            'id' => $a->id,
            'ownerId' => $a->ownerId,
            'position' => $a->position(),
            'red' => $a->red(),
            'blue' => $a->blue(),
            'foodNeed' => $a->foodNeed(),
            'traits' => array_map(
                static fn (AttachedTrait $t): array => [
                    'cardId' => $t->cardId,
                    'cardType' => $t->cardType,
                    'traitId' => $t->traitId,
                    'face' => $t->face->value,
                    'used' => $t->used,
                    'fat' => $t->fat,
                ],
                $a->traits()
            ),
        ];
    }
}
