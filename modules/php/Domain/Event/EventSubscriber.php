<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

interface EventSubscriber
{
    public function handle(DomainEvent $event): void;
}
