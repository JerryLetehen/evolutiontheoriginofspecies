<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Board;

/**
 * One feeding turn of one player, from the moment they become active until a closing action
 * (take food, attack, use fat) or a pass. Free actions (Grazing, Piracy, Hibernation) do not end it,
 * so it remembers what they used and what they now forbid (open-questions.md, items 30, 35).
 * Saved between requests, because each free action is its own request.
 */
final class FeedingAct
{
    /**
     * @param list<int>    $usedCards trait cards used in this feeding turn (Grazing: once per feeding turn)
     * @param list<string> $flags     restrictions set by free actions (for example FeedingOptions::CLOSE_WITH_FOOD_OR_ATTACK)
     */
    public function __construct(
        public array $usedCards = [],
        public array $flags = [],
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
    }

    /** True if no free action was used yet. */
    public function isEmpty(): bool
    {
        return $this->usedCards === [] && $this->flags === [];
    }

    /** @return array{used_cards: list<int>, flags: list<string>} */
    public function toArray(): array
    {
        return ['used_cards' => $this->usedCards, 'flags' => $this->flags];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            array_values(array_map('intval', (array) ($data['used_cards'] ?? []))),
            array_values(array_map('strval', (array) ($data['flags'] ?? []))),
        );
    }
}
