<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Subscribers;

use Bga\GameFramework\PlayerStats;
use Bga\GameFramework\TableStats;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\DomainEvent;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\EventSubscriber;

/** Keeps the BGA statistics (stats.jsonc) in step with the domain events. */
final class StatsSubscriber implements EventSubscriber
{
    public function __construct(
        private readonly TableStats $tableStats,
        private readonly PlayerStats $playerStats,
    ) {
    }

    public function handle(DomainEvent $event): void
    {
        $d = $event->data();

        match ($event->name()) {
            'turn_started' => $this->tableStats->inc('turns_played', 1),
            'animal_played' => $this->playerStats->inc('animals_played', 1, $d['player_id']),
            'food_taken' => $this->playerStats->inc('food_taken', 1, $d['player_id']),
            'trait_played' => $this->playerStats->inc('traits_played', 1, $d['player_id']),
            'animal_eaten' => $this->eaten($d),
            'animal_died' => $this->playerStats->inc('animals_lost', 1, $d['owner_id']),
            default => null,
        };
    }

    /** @param array<string, mixed> $d */
    private function eaten(array $d): void
    {
        $this->playerStats->inc('animals_eaten', 1, $d['attacker_owner_id']);
        $this->playerStats->inc('animals_lost', 1, $d['victim_owner_id']);
    }
}
