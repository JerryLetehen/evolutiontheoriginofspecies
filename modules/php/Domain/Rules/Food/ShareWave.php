<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

/** @see docs/spec/open-questions.md item 48 */
final class ShareWave
{
    public const PICK_ANIMAL = 'animal';
    public const PICK_ORDER = 'order';

    /**
     * @param list<array{int, bool}> $queue
     * @param array{int, bool}|null $current
     * @param list<int> $usedLinks
     * @param array<string, list<int>> $got
     * @param list<int> $choice
     * @param list<int> $remaining
     */
    public function __construct(
        public array $queue = [],
        public ?array $current = null,
        public array $remaining = [],
        public ?int $active = null,
        public array $usedLinks = [],
        public array $got = [],
        public array $choice = [],
        public string $choiceKind = '',
        public bool $afterFreeAction = false,
    ) {
    }

    public static function start(int $animalId, bool $red): self
    {
        return new self(queue: [[$animalId, $red]]);
    }

    public function hasGot(string $traitId, int $animalId): bool
    {
        return in_array($animalId, $this->got[$traitId] ?? [], true);
    }

    public function markGot(string $traitId, int $animalId): void
    {
        $this->got[$traitId][] = $animalId;
    }

    public function isUsed(int $linkCardId): bool
    {
        return in_array($linkCardId, $this->usedLinks, true);
    }

    public function waitsForChoice(): bool
    {
        return $this->choice !== [];
    }

    public function clearChoice(): void
    {
        $this->choice = [];
        $this->choiceKind = '';
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'queue' => $this->queue,
            'current' => $this->current,
            'remaining' => $this->remaining,
            'active' => $this->active,
            'used_links' => $this->usedLinks,
            'got' => $this->got,
            'choice' => $this->choice,
            'choice_kind' => $this->choiceKind,
            'after_free_action' => $this->afterFreeAction,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $pair = static fn (array $p): array => [(int) $p[0], (bool) $p[1]];
        $ints = static fn (mixed $v): array => array_values(array_map('intval', (array) $v));
        $got = [];
        foreach ((array) ($data['got'] ?? []) as $traitId => $ids) {
            $got[(string) $traitId] = $ints($ids);
        }

        return new self(
            queue: array_values(array_map($pair, (array) ($data['queue'] ?? []))),
            current: isset($data['current']) && is_array($data['current']) ? $pair($data['current']) : null,
            remaining: $ints($data['remaining'] ?? []),
            active: isset($data['active']) ? (int) $data['active'] : null,
            usedLinks: $ints($data['used_links'] ?? []),
            got: $got,
            choice: $ints($data['choice'] ?? []),
            choiceKind: (string) ($data['choice_kind'] ?? ''),
            afterFreeAction: (bool) ($data['after_free_action'] ?? false),
        );
    }
}
