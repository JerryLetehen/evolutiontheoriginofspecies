<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** @see docs/spec/09-analytics.md */
interface DomainEvent
{
    public function name(): string;

    /** @return array<string, mixed> */
    public function data(): array;
}
