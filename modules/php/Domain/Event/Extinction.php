<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/**
 * All animals that die at the end of a feeding phase, as one event. The single `AnimalDied` events
 * are still published, for stats and the live score. The client shows the extinction as one action.
 *
 * @see docs/spec/09-analytics.md
 */
final readonly class Extinction implements DomainEvent
{
    /** @param list<AnimalDied> $died */
    public function __construct(
        public array $died,
    ) {
    }

    public function name(): string
    {
        return 'extinction';
    }

    public function data(): array
    {
        return ['animals' => array_map(static fn (AnimalDied $e): array => $e->data(), $this->died)];
    }
}
