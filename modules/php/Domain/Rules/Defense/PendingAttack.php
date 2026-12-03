<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

/** @see docs/spec/03-traits.md */
final readonly class PendingAttack
{
    /** @param list<string> $tried */
    public function __construct(
        public int $attackerId,
        public int $targetId,
        public array $tried = [],
    ) {
    }

    public function redirectTo(int $targetId): self
    {
        return new self($this->attackerId, $targetId, []);
    }

    public function withTried(string $traitId): self
    {
        return new self($this->attackerId, $this->targetId, [...$this->tried, $traitId]);
    }

    public function hasTried(string $traitId): bool
    {
        return in_array($traitId, $this->tried, true);
    }

    /** @return array{attacker_id: int, target_id: int, tried: list<string>} */
    public function toArray(): array
    {
        return ['attacker_id' => $this->attackerId, 'target_id' => $this->targetId, 'tried' => $this->tried];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (int) $data['attacker_id'],
            (int) $data['target_id'],
            array_values(array_map('strval', (array) ($data['tried'] ?? []))),
        );
    }
}
