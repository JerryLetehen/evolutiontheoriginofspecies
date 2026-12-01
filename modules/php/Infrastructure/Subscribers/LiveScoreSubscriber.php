<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Subscribers;

use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\UpdateLiveScore;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\DomainEvent;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\EventSubscriber;

/** Recounts the live score after every event that changes what is on the table. */
final class LiveScoreSubscriber implements EventSubscriber
{
    /** pair_trait_played: a pairwise card scores 1. defense_used: Tail Loss drops a trait (and adds a discard). */
    private const CHANGES_SCORE = ['animal_played', 'trait_played', 'pair_trait_played', 'animal_eaten', 'animal_died', 'defense_used'];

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
