<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\AttackStarted;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\AttackResolver;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Feeding: attack with a Carnivorous instead of taking a token (a closing action).
 * The target's defenses run next. If the defender must choose, the attack waits (AttackResponse).
 * An eaten animal and its trait cards go to its owner's discard pile.
 */
final class Attack
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly FeedingOptions $options,
        private readonly AttackResolver $resolver,
        private readonly AttackFlow $flow,
    ) {
    }

    /** @return array<int, list<int>> attacker id => target ids (for getArgs) */
    public function options(int $playerId): array
    {
        return $this->options->attacks($this->boards->load(), $playerId);
    }

    /** Returns the defender's player id if they must answer, null when the attack is over. */
    public function run(int $playerId, int $attackerId, int $targetId): ?int
    {
        $board = $this->boards->load();
        if (!$board->hasAnimal($attackerId) || $board->animal($attackerId)->ownerId !== $playerId) {
            throw new RuleViolation(RuleViolation::ATTACK_NOT_ALLOWED);
        }

        $this->resolver->begin($board, $attackerId, $targetId);
        $this->boards->save($board);
        $this->events->publish(new AttackStarted(
            $attackerId,
            $playerId,
            $targetId,
            $board->animal($targetId)->ownerId,
        ));

        return $this->flow->proceed($board);
    }
}
