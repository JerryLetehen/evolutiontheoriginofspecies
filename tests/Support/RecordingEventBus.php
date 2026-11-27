<?php

declare(strict_types=1);

namespace Tests\Support;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\DomainEvent;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;

final class RecordingEventBus implements EventBus
{
    /** @var list<DomainEvent> */
    public array $events = [];

    public function publish(DomainEvent $event): void
    {
        $this->events[] = $event;
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_map(static fn (DomainEvent $e): string => $e->name(), $this->events);
    }
}
