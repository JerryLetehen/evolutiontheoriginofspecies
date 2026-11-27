<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga;

use Bga\GameFramework\Db\Globals;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Closure;

/**
 * Turn data lives in BGA globals, animals in the `animal` table (dbmodel.sql).
 * The only class that knows these names. Every value written to SQL is an int.
 */
final class BgaBoardRepository implements BoardRepository
{
    private const FIRST_PLAYER = 'first_player_id';
    private const TURN = 'turn_no';
    private const CURSOR = 'cursor';
    private const FOOD_BANK = 'food_bank';
    private const PASSED = 'passed';
    private const LAST_TURN = 'last_turn';

    /** @param Closure(): list<int> $playerOrder player ids, clockwise */
    public function __construct(
        private readonly Globals $globals,
        private readonly Db $db,
        private readonly Closure $playerOrder,
    ) {
    }

    public function load(): Board
    {
        $animals = array_map(
            static fn (array $row): Animal => new Animal(
                (int) $row['animal_id'],
                (int) $row['owner_id'],
                (int) $row['position'],
                (int) $row['red'],
                (int) $row['blue'],
            ),
            $this->db->rows('SELECT `animal_id`, `owner_id`, `position`, `red`, `blue` FROM `animal`')
        );

        return new Board(
            players: ($this->playerOrder)(),
            firstPlayerId: (int) $this->globals->get(self::FIRST_PLAYER, 0),
            turnNo: (int) $this->globals->get(self::TURN, 0),
            cursor: (int) $this->globals->get(self::CURSOR, 0),
            foodBank: (int) $this->globals->get(self::FOOD_BANK, 0),
            passed: array_map('intval', (array) $this->globals->get(self::PASSED, [])),
            animals: $animals,
            lastTurn: (bool) $this->globals->get(self::LAST_TURN, false),
        );
    }

    public function save(Board $board): void
    {
        $this->globals->set(self::FIRST_PLAYER, $board->firstPlayerId);
        $this->globals->set(self::TURN, $board->turnNo);
        $this->globals->set(self::CURSOR, $board->cursor);
        $this->globals->set(self::FOOD_BANK, $board->foodBank);
        $this->globals->set(self::PASSED, $board->passedPlayers());
        $this->globals->set(self::LAST_TURN, $board->lastTurn);

        // The table is small (one row per animal), so rewriting it is simpler than diffing.
        // BGA runs each action in one transaction, so a failure rolls this back too.
        $this->db->exec('DELETE FROM `animal`');
        $values = array_map(
            static fn (Animal $a): string => sprintf(
                '(%d, %d, %d, %d, %d)',
                $a->id,
                $a->ownerId,
                $a->position,
                $a->red(),
                $a->blue(),
            ),
            $board->animals()
        );
        if ($values !== []) {
            $this->db->exec(
                'INSERT INTO `animal` (`animal_id`, `owner_id`, `position`, `red`, `blue`) VALUES '
                . implode(', ', $values)
            );
        }
    }
}
