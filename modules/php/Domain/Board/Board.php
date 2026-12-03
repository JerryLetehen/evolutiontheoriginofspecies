<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Board;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\PendingAttack;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\ShareWave;
use InvalidArgumentException;

final class Board
{
    /** @var array<int, true> */
    private array $passed = [];

    /** @var array<int, Animal> */
    private array $animals = [];

    /** @var array<int, Link> */
    private array $links = [];

    /** @var array<int, true> */
    private array $poisoned = [];

    /**
     * @param list<int> $players
     * @param list<int> $passed
     * @param int $cursor
     * @param list<Animal> $animals
     * @param list<int> $poisoned
     * @param list<Link> $links
     */
    public function __construct(
        private readonly array $players,
        public int $firstPlayerId = 0,
        public int $turnNo = 0,
        public int $cursor = 0,
        public int $foodBank = 0,
        array $passed = [],
        array $animals = [],
        public bool $lastTurn = false,
        array $poisoned = [],
        public ?PendingAttack $attack = null,
        array $links = [],
        public ?ShareWave $share = null,
        public FeedingAct $act = new FeedingAct(),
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
        foreach ($animals as $animal) {
            $this->assertKnown($animal->ownerId);
            $this->animals[$animal->id] = $animal;
        }
        foreach ($poisoned as $animalId) {
            $this->poisoned[$animalId] = true;
        }
        foreach ($links as $link) {
            $this->addLink($link);
        }
    }

    public function addLink(Link $link): void
    {
        $this->animal($link->animalA);
        $this->animal($link->animalB);
        if (isset($this->links[$link->cardId])) {
            throw new InvalidArgumentException("Link {$link->cardId} already exists");
        }
        $this->links[$link->cardId] = $link;
    }

    /** @return list<Link> */
    public function links(): array
    {
        $links = $this->links;
        ksort($links);

        return array_values($links);
    }

    /** @return list<Link> */
    public function linksOf(int $animalId): array
    {
        return array_values(array_filter($this->links(), static fn (Link $l): bool => $l->touches($animalId)));
    }

    /** @return list<Link> */
    public function linksOwnedBy(int $playerId): array
    {
        return array_values(array_filter(
            $this->links(),
            fn (Link $l): bool => $this->animal($l->animalA)->ownerId === $playerId
        ));
    }

    public function hasLink(int $cardId): bool
    {
        return isset($this->links[$cardId]);
    }

    public function removeLink(int $cardId): Link
    {
        if (!isset($this->links[$cardId])) {
            throw new InvalidArgumentException("Unknown link $cardId");
        }
        $link = $this->links[$cardId];
        unset($this->links[$cardId]);

        return $link;
    }

    public function poison(int $animalId): void
    {
        $this->animal($animalId);
        $this->poisoned[$animalId] = true;
    }

    public function isPoisoned(int $animalId): bool
    {
        return isset($this->poisoned[$animalId]);
    }

    /** @return list<int> */
    public function poisonedAnimals(): array
    {
        return array_keys($this->poisoned);
    }

    public function clearPoison(): void
    {
        $this->poisoned = [];
    }

    /** @return list<Animal> */
    public function animalsClockwiseFrom(int $playerId): array
    {
        $start = $this->indexOf($playerId);
        $order = array_merge(array_slice($this->players, $start), array_slice($this->players, 0, $start));
        $out = [];
        foreach ($order as $seat) {
            array_push($out, ...$this->animalsOf($seat));
        }

        return $out;
    }

    /** @return list<Animal> */
    public function animals(): array
    {
        $out = [];
        foreach ($this->players as $playerId) {
            array_push($out, ...$this->animalsOf($playerId));
        }

        return $out;
    }

    /** @return list<Animal> */
    public function animalsOf(int $playerId): array
    {
        $own = array_values(array_filter(
            $this->animals,
            static fn (Animal $a): bool => $a->ownerId === $playerId
        ));
        usort($own, static fn (Animal $a, Animal $b): int => $a->position() <=> $b->position());

        return $own;
    }

    public function hasAnimal(int $animalId): bool
    {
        return isset($this->animals[$animalId]);
    }

    public function animal(int $animalId): Animal
    {
        if (!isset($this->animals[$animalId])) {
            throw new InvalidArgumentException("Unknown animal $animalId");
        }

        return $this->animals[$animalId];
    }

    public function addAnimal(int $cardId, int $ownerId, ?int $position = null): Animal
    {
        $this->assertKnown($ownerId);
        if (isset($this->animals[$cardId])) {
            throw new InvalidArgumentException("Animal $cardId already exists");
        }
        $row = $this->animalsOf($ownerId);
        $position ??= count($row) + 1;
        if ($position < 1 || $position > count($row) + 1) {
            throw new InvalidArgumentException("No place $position in the row of $ownerId");
        }
        foreach ($row as $index => $existing) {
            $place = $index + 1;
            $existing->moveTo($place >= $position ? $place + 1 : $place);
        }
        $animal = new Animal($cardId, $ownerId, $position);
        $this->animals[$cardId] = $animal;

        return $animal;
    }

    public function slotCount(int $playerId): int
    {
        return count($this->animalsOf($playerId)) + 1;
    }

    /** @return list<Link> */
    public function removeAnimal(int $animalId): array
    {
        $ownerId = $this->animal($animalId)->ownerId;
        $removed = $this->linksOf($animalId);
        foreach ($removed as $link) {
            unset($this->links[$link->cardId]);
        }
        unset($this->animals[$animalId], $this->poisoned[$animalId]);
        foreach ($this->animalsOf($ownerId) as $index => $animal) {
            $animal->moveTo($index + 1);
        }

        return $removed;
    }

    /** @return list<int> */
    public function playersFromFirst(): array
    {
        $start = $this->indexOf($this->firstPlayerId);

        return array_merge(array_slice($this->players, $start), array_slice($this->players, 0, $start));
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

    public function __clone()
    {
        foreach ($this->animals as $id => $animal) {
            $this->animals[$id] = clone $animal;
        }
        $this->act = clone $this->act;
        if ($this->share !== null) {
            $this->share = clone $this->share;
        }
    }

    public function startTurn(): void
    {
        $this->clearPoison();
        $this->turnNo++;
        if ($this->turnNo > 1) {
            $this->firstPlayerId = $this->playerAfter($this->firstPlayerId);
        }
    }

    public function beginPhase(): void
    {
        $this->passed = [];
        $this->cursor = $this->playerBefore($this->firstPlayerId);
        $this->act = new FeedingAct();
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

    public function nextActor(): ?int
    {
        $candidate = $this->cursor;
        for ($i = 0; $i < count($this->players); $i++) {
            $candidate = $this->playerAfter($candidate);
            if (!$this->hasPassed($candidate)) {
                $this->cursor = $candidate;
                $this->act = new FeedingAct();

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
