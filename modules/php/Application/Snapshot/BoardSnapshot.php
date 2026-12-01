<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Snapshot;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\AttachedTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Link;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\CardCatalog;

/**
 * The public board as the client sees it (getAllDatas). The client rebuilds its view model from
 * this plus the notifications that follow, so keep it in step with the event payloads.
 * Hidden information (hands, deck order, animal card fronts) never goes in here.
 */
final class BoardSnapshot
{
    /** @return array<string, mixed> */
    public static function of(Board $board, ?CardCatalog $catalog = null): array
    {
        $catalog ??= BaseGame::catalog();

        return [
            'turnNo' => $board->turnNo,
            'firstPlayerId' => $board->firstPlayerId,
            'foodBank' => $board->foodBank,
            'passed' => $board->passedPlayers(),
            'lastTurn' => $board->lastTurn,
            'animals' => array_map(self::animal(...), $board->animals()),
            'poisoned' => $board->poisonedAnimals(),
            'links' => array_map(
                static fn (Link $l): array => [
                    'cardId' => $l->cardId,
                    'cardType' => $l->cardType,
                    'traitId' => $l->traitId,
                    'face' => $l->face->value,
                    'animalA' => $l->animalA,
                    'animalB' => $l->animalB,
                    'directed' => $catalog->trait($l->traitId)->directed,
                ],
                $board->links()
            ),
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
            'fedByTrait' => $a->fedByTrait(),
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
