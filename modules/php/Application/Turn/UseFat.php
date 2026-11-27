<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FatUsed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Feeding: instead of taking a red token, turn fat tokens of one unfed animal into blue tokens.
 * A closing action. It counts as the forced action, like an attack.
 */
final class UseFat
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly FeedingOptions $options,
    ) {
    }

    /** @return array<int, int> animal id => most fat it may use (for getArgs) */
    public function options(int $playerId): array
    {
        return $this->options->fatUses($this->boards->load(), $playerId);
    }

    public function run(int $playerId, int $animalId, int $count): void
    {
        $board = $this->boards->load();
        $max = $this->options->fatUses($board, $playerId)[$animalId] ?? 0;
        if ($count < 1 || $count > $max) {
            throw new RuleViolation(RuleViolation::FAT_NOT_ALLOWED);
        }

        $board->animal($animalId)->useFat($count);
        $this->boards->save($board);

        $this->events->publish(new FatUsed($playerId, $animalId, $count, auto: false));
    }
}
