<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/** Turns a domain event into an output: a notification, a stat, an analytics row. */
interface EventSubscriber
{
    public function handle(DomainEvent $event): void;
}
