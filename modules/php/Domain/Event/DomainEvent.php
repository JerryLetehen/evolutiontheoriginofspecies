<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/**
 * A fact that happened in the game. Carries ids and numbers only, never text.
 * See docs/spec/09-analytics.md.
 */
interface DomainEvent
{
    /** Stable snake_case name. Never rename it once the game is live. */
    public function name(): string;

    /** @return array<string, mixed> JSON-safe values only */
    public function data(): array;
}
