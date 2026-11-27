<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense;

/**
 * An attack that has started and waits for the defenses (docs/spec/03-traits.md, attack pipeline step 3).
 * Saved between requests, because the defender may have to choose (AttackResponse state).
 * $tried: defenses already used on the current target in this attack (for example a failed Running).
 */
final readonly class PendingAttack
{
    /** @param list<string> $tried trait ids */
    public function __construct(
        public int $attackerId,
        public int $targetId,
        public array $tried = [],
    ) {
    }

    /** A new target starts with no tried defenses: it is another animal. */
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
