<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga;

use Bga\GameFramework\Db\Globals;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Closure;

/**
 * Stores the board in BGA globals. Slice 0 only has turn data. Animals get their own tables later
 * (dbmodel.sql) and this class will read and write them too.
 */
final class BgaBoardRepository implements BoardRepository
{
    private const FIRST_PLAYER = 'first_player_id';
    private const TURN = 'turn_no';
    private const CURSOR = 'cursor';
    private const FOOD_BANK = 'food_bank';
    private const PASSED = 'passed';

    /** @param Closure(): list<int> $playerOrder player ids, clockwise */
    public function __construct(
        private readonly Globals $globals,
        private readonly Closure $playerOrder,
    ) {
    }

    public function load(): Board
    {
        return new Board(
            players: ($this->playerOrder)(),
            firstPlayerId: (int) $this->globals->get(self::FIRST_PLAYER, 0),
            turnNo: (int) $this->globals->get(self::TURN, 0),
            cursor: (int) $this->globals->get(self::CURSOR, 0),
            foodBank: (int) $this->globals->get(self::FOOD_BANK, 0),
            passed: array_map('intval', (array) $this->globals->get(self::PASSED, [])),
        );
    }

    public function save(Board $board): void
    {
        $this->globals->set(self::FIRST_PLAYER, $board->firstPlayerId);
        $this->globals->set(self::TURN, $board->turnNo);
        $this->globals->set(self::CURSOR, $board->cursor);
        $this->globals->set(self::FOOD_BANK, $board->foodBank);
        $this->globals->set(self::PASSED, $board->passedPlayers());
    }
}
