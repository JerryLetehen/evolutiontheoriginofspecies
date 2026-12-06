<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Board;

/** @see docs/spec/open-questions.md items 30, 35 */
final class FeedingAct
{
    /**
     * @param list<int> $usedCards
     * @param list<string> $flags
     * @param int $skips Skip rounds in a row. Any action resets it. It survives from one turn to the next.
     */
    public function __construct(
        public array $usedCards = [],
        public array $flags = [],
        public int $skips = 0,
    ) {
    }

    public function used(int $cardId): bool
    {
        return in_array($cardId, $this->usedCards, true);
    }

    public function use(int $cardId): void
    {
        if (!$this->used($cardId)) {
            $this->usedCards[] = $cardId;
        }
        $this->skips = 0;
    }

    public function has(string $flag): bool
    {
        return in_array($flag, $this->flags, true);
    }

    public function flag(string $flag): void
    {
        if (!$this->has($flag)) {
            $this->flags[] = $flag;
        }
        $this->skips = 0;
    }

    /** The player did something (not a skip). */
    public function acted(): void
    {
        $this->skips = 0;
    }

    public function isEmpty(): bool
    {
        return $this->usedCards === [] && $this->flags === [] && $this->skips === 0;
    }

    /** @return array{used_cards: list<int>, flags: list<string>, skips: int} */
    public function toArray(): array
    {
        return ['used_cards' => $this->usedCards, 'flags' => $this->flags, 'skips' => $this->skips];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            array_values(array_map('intval', (array) ($data['used_cards'] ?? []))),
            array_values(array_map('strval', (array) ($data['flags'] ?? []))),
            (int) ($data['skips'] ?? 0),
        );
    }
}
