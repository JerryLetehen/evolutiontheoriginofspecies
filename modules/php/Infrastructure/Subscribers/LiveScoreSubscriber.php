<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Subscribers;

use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\UpdateLiveScore;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\DomainEvent;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\EventSubscriber;

/** Recounts the live score after every event that changes what is on the table. */
final class LiveScoreSubscriber implements EventSubscriber
{
    private const CHANGES_SCORE = ['animal_played', 'trait_played', 'animal_eaten', 'animal_died'];

    public function __construct(
        private readonly UpdateLiveScore $liveScore,
    ) {
    }

    public function handle(DomainEvent $event): void
    {
        if (in_array($event->name(), self::CHANGES_SCORE, true)) {
            $this->liveScore->run();
        }
    }
}
