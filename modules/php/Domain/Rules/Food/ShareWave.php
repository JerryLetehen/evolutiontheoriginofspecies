<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

/**
 * The pairwise chain of one food event, while its owner must pick the next link.
 * Saved in a BGA global between requests.
 *
 * @see docs/spec/open-questions.md items 48, 49
 */
final class ShareWave
{
    /**
     * @param array<int, array{int, bool}> $fed animal id => [tokens it got in this chain so far, it got a red token]
     * @param list<int> $usedLinks
     */
    public function __construct(
        public int $ownerId,
        public array $fed = [],
        public array $usedLinks = [],
        public bool $afterFreeAction = false,
        public ?int $afterEatBy = null,
    ) {
    }

    public static function start(int $ownerId, int $animalId, int $tokens, bool $red): self
    {
        $wave = new self($ownerId);
        $wave->feed($animalId, $tokens, $red);

        return $wave;
    }

    public function feed(int $animalId, int $tokens, bool $red): void
    {
        if ($tokens <= 0) {
            return;
        }
        [$got, $gotRed] = $this->fed[$animalId] ?? [0, false];
        $this->fed[$animalId] = [$got + $tokens, $gotRed || $red];
    }

    public function hasFood(int $animalId): bool
    {
        return isset($this->fed[$animalId]);
    }

    /** Blue tokens a link from this animal carries: all it got in this chain so far (owner, item 49). */
    public function carry(int $animalId): int
    {
        return $this->fed[$animalId][0] ?? 0;
    }

    public function gotRed(int $animalId): bool
    {
        return $this->fed[$animalId][1] ?? false;
    }

    public function use(int $linkCardId): void
    {
        $this->usedLinks[] = $linkCardId;
    }

    public function isUsed(int $linkCardId): bool
    {
        return in_array($linkCardId, $this->usedLinks, true);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $fed = [];
        foreach ($this->fed as $animalId => [$tokens, $red]) {
            $fed[] = [$animalId, $tokens, $red];
        }

        return [
            'owner_id' => $this->ownerId,
            'fed' => $fed,
            'used_links' => $this->usedLinks,
            'after_free_action' => $this->afterFreeAction,
            'after_eat_by' => $this->afterEatBy,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $fed = [];
        foreach ((array) ($data['fed'] ?? []) as $row) {
            $row = (array) $row;
            $fed[(int) $row[0]] = [(int) $row[1], (bool) $row[2]];
        }

        return new self(
            ownerId: (int) ($data['owner_id'] ?? 0),
            fed: $fed,
            usedLinks: array_values(array_map('intval', (array) ($data['used_links'] ?? []))),
            afterFreeAction: (bool) ($data['after_free_action'] ?? false),
            afterEatBy: isset($data['after_eat_by']) ? (int) $data['after_eat_by'] : null,
        );
    }
}
