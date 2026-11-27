<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Board;

use InvalidArgumentException;

/**
 * The table state in memory. Aggregate root: loaded before an action, saved after it.
 * Slice 0 holds turn order, pass flags and the food bank. Animals come in slice 1.
 */
final class Board
{
    /** @var array<int, true> player id => passed */
    private array $passed = [];

    /**
     * @param list<int> $players   player ids, clockwise
     * @param list<int> $passed    player ids that passed in the current phase
     * @param int       $cursor    player who acted last in the current phase (0 = none yet)
     */
    public function __construct(
        private readonly array $players,
        public int $firstPlayerId = 0,
        public int $turnNo = 0,
        public int $cursor = 0,
        public int $foodBank = 0,
        array $passed = [],
    ) {
        if ($players === []) {
            throw new InvalidArgumentException('A board needs at least one player');
        }
        if ($this->firstPlayerId === 0) {
            $this->firstPlayerId = $players[0];
        }
        $this->assertKnown($this->firstPlayerId);
        foreach ($passed as $playerId) {
            $this->assertKnown($playerId);
            $this->passed[$playerId] = true;
        }
    }

    /** @return list<int> */
    public function players(): array
    {
        return $this->players;
    }

    public function playerCount(): int
    {
        return count($this->players);
    }

    /** Starts a new turn. The first player moves one seat clockwise after the first turn. */
    public function startTurn(): void
    {
        $this->turnNo++;
        if ($this->turnNo > 1) {
            $this->firstPlayerId = $this->playerAfter($this->firstPlayerId);
        }
    }

    /** Clears the pass flags and points the cursor at the player before the first player. */
    public function beginPhase(): void
    {
        $this->passed = [];
        $this->cursor = $this->playerBefore($this->firstPlayerId);
    }

    public function playerAfter(int $playerId): int
    {
        $index = $this->indexOf($playerId);

        return $this->players[($index + 1) % count($this->players)];
    }

    public function playerBefore(int $playerId): int
    {
        $index = $this->indexOf($playerId);

        return $this->players[($index - 1 + count($this->players)) % count($this->players)];
    }

    public function pass(int $playerId): void
    {
        $this->assertKnown($playerId);
        $this->passed[$playerId] = true;
    }

    public function hasPassed(int $playerId): bool
    {
        return isset($this->passed[$playerId]);
    }

    /** @return list<int> */
    public function passedPlayers(): array
    {
        return array_keys($this->passed);
    }

    public function everyonePassed(): bool
    {
        return count($this->passed) === count($this->players);
    }

    /**
     * Moves the cursor to the next player who has not passed, going clockwise from the cursor.
     * Returns null when everyone has passed.
     */
    public function nextActor(): ?int
    {
        $candidate = $this->cursor;
        for ($i = 0; $i < count($this->players); $i++) {
            $candidate = $this->playerAfter($candidate);
            if (!$this->hasPassed($candidate)) {
                $this->cursor = $candidate;

                return $candidate;
            }
        }

        return null;
    }

    private function indexOf(int $playerId): int
    {
        $index = array_search($playerId, $this->players, true);
        if ($index === false) {
            throw new InvalidArgumentException("Unknown player $playerId");
        }

        return $index;
    }

    private function assertKnown(int $playerId): void
    {
        $this->indexOf($playerId);
    }
}
