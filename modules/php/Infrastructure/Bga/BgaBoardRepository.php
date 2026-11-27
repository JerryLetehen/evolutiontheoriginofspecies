<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga;

use Bga\GameFramework\Db\Globals;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\AttachedTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\CardCatalog;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\PendingAttack;
use Closure;

/**
 * Turn data lives in BGA globals, animals in the `animal` table, traits in `animal_trait` (dbmodel.sql).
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
    private const POISONED = 'poisoned';
    private const ATTACK = 'attack_context';

    /** @param Closure(): list<int> $playerOrder player ids, clockwise */
    public function __construct(
        private readonly Globals $globals,
        private readonly Db $db,
        private readonly Closure $playerOrder,
        private readonly CardCatalog $catalog,
    ) {
    }

    public function load(): Board
    {
        $traits = [];
        $rows = $this->db->rows(
            'SELECT t.`trait_card_id`, t.`animal_id`, t.`trait_id`, t.`face`, t.`used`, t.`fat`, c.`card_type` '
            . 'FROM `animal_trait` t JOIN `card` c ON c.`card_id` = t.`trait_card_id` '
            . 'ORDER BY t.`trait_card_id`'
        );
        foreach ($rows as $row) {
            $traitId = (string) $row['trait_id'];
            $traits[(int) $row['animal_id']][] = new AttachedTrait(
                (int) $row['trait_card_id'],
                (string) $row['card_type'],
                $traitId,
                Face::from((string) $row['face']),
                $this->catalog->trait($traitId)->foodModifier,
                (bool) (int) $row['used'],
                (bool) (int) $row['fat'],
            );
        }

        $animals = array_map(
            static fn (array $row): Animal => new Animal(
                (int) $row['animal_id'],
                (int) $row['owner_id'],
                (int) $row['position'],
                (int) $row['red'],
                (int) $row['blue'],
                $traits[(int) $row['animal_id']] ?? [],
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
            poisoned: array_map('intval', (array) $this->globals->get(self::POISONED, [])),
            attack: $this->attack(),
        );
    }

    private function attack(): ?PendingAttack
    {
        $data = $this->globals->get(self::ATTACK);

        return is_array($data) ? PendingAttack::fromArray($data) : null;
    }

    public function save(Board $board): void
    {
        $this->globals->set(self::FIRST_PLAYER, $board->firstPlayerId);
        $this->globals->set(self::TURN, $board->turnNo);
        $this->globals->set(self::CURSOR, $board->cursor);
        $this->globals->set(self::FOOD_BANK, $board->foodBank);
        $this->globals->set(self::PASSED, $board->passedPlayers());
        $this->globals->set(self::LAST_TURN, $board->lastTurn);
        $this->globals->set(self::POISONED, $board->poisonedAnimals());
        if ($board->attack === null) {
            $this->globals->delete(self::ATTACK);
        } else {
            $this->globals->set(self::ATTACK, $board->attack->toArray());
        }

        // The table is small (one row per animal), so rewriting it is simpler than diffing.
        // BGA runs each action in one transaction, so a failure rolls this back too.
        $this->db->exec('DELETE FROM `animal`');
        $values = array_map(
            static fn (Animal $a): string => sprintf(
                '(%d, %d, %d, %d, %d)',
                $a->id,
                $a->ownerId,
                $a->position(),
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

        // Trait and face ids come from our own catalog (checked against it), never from user text.
        $this->db->exec('DELETE FROM `animal_trait`');
        $traitValues = [];
        foreach ($board->animals() as $animal) {
            foreach ($animal->traits() as $t) {
                $this->catalog->trait($t->traitId);
                $traitValues[] = sprintf(
                    "(%d, %d, '%s', '%s', %d, %d)",
                    $t->cardId,
                    $animal->id,
                    $t->traitId,
                    $t->face->value,
                    $t->used ? 1 : 0,
                    $t->fat ? 1 : 0,
                );
            }
        }
        if ($traitValues !== []) {
            $this->db->exec(
                'INSERT INTO `animal_trait` (`trait_card_id`, `animal_id`, `trait_id`, `face`, `used`, `fat`) VALUES '
                . implode(', ', $traitValues)
            );
        }
    }
}
