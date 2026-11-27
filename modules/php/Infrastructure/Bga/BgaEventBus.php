<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\DomainEvent;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\EventSubscriber;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;

/** Sends each event to every subscriber, in the order given. */
final class BgaEventBus implements EventBus
{
    /** @param list<EventSubscriber> $subscribers */
    public function __construct(
        private readonly array $subscribers,
    ) {
    }

    public function publish(DomainEvent $event): void
    {
        foreach ($this->subscribers as $subscriber) {
            $subscriber->handle($event);
        }
    }
}
