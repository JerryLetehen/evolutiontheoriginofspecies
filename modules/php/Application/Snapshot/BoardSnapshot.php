<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Snapshot;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\AttachedTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Link;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\CardCatalog;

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
            'animals' => array_map(static fn (Animal $a): array => self::animal($a, $board), $board->animals()),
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
    private static function animal(Animal $a, Board $board): array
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
                    'used' => $t->used || $board->act->used($t->cardId),   // Grazing is used for one feeding turn
                    'resting' => $t->isResting($board->turnNo),
                    'fat' => $t->fat,
                ],
                $a->traits()
            ),
        ];
    }
}
