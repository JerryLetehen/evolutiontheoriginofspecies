<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;

/**
 * Moves for a player who left the game (BGA zombie mode, level 2: the move with the best immediate gain,
 * docs/spec/12-implementation-plan.md, Zombie mode). Only legal moves, chosen from the same options the
 * client gets, so a zombie never needs rules of its own.
 * - Development: a card played as an animal is worth 2 points, more than any trait, so it plays its first
 *   card as a new animal at the end of the row while it has cards. Then it passes.
 * - Feeding: an attack gives 2 tokens, so it attacks when it can. Else it feeds its first hungry animal,
 *   else stores fat, else passes. It uses no free actions.
 */
final class ZombieMoves
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly CardZones $cards,
        private readonly FeedingOptions $options,
    ) {
    }

    public function development(int $playerId): ZombieMove
    {
        $hand = $this->cards->hand($playerId);
        if ($hand === []) {
            return ZombieMove::pass();
        }
        $position = count($this->boards->load()->animalsOf($playerId)) + 1;

        return new ZombieMove(ZombieMove::ANIMAL, $hand[0], $position);
    }

    public function feeding(int $playerId): ZombieMove
    {
        $board = $this->boards->load();

        $attacks = $this->options->attacks($board, $playerId);
        if ($attacks !== []) {
            $attacker = array_key_first($attacks);

            return new ZombieMove(ZombieMove::ATTACK, $attacker, $attacks[$attacker][0]);
        }

        $take = $this->options->takeFood($board, $playerId);
        foreach ($take as $animalId) {
            if (!$board->animal($animalId)->isFed()) {
                return new ZombieMove(ZombieMove::TAKE_FOOD, $animalId);
            }
        }
        if ($take !== []) {
            return new ZombieMove(ZombieMove::TAKE_FOOD, $take[0]);   // into fat
        }

        return ZombieMove::pass();
    }
}
