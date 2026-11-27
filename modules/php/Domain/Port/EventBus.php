<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Port;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\DomainEvent;

interface EventBus
{
    public function publish(DomainEvent $event): void;
}
