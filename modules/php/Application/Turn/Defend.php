<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\AttackResolver;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\DefenseOption;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * AttackResponse: the owner of the attacked animal uses a defense, or none (open-questions.md, item 14).
 * A forced defense (Mimicry) cannot be declined. A defender who left uses the forced one with the first
 * legal choice and declines the rest (items 15, 45).
 */
final class Defend
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly AttackResolver $resolver,
        private readonly AttackFlow $flow,
    ) {
    }

    /** @return array{attackerId: int, targetId: int, canDecline: bool, defenses: list<DefenseOption>} */
    public function options(): array
    {
        $board = $this->boards->load();
        $attack = $board->attack;
        if ($attack === null) {
            throw new RuleViolation(RuleViolation::NO_ATTACK);
        }

        return [
            'attackerId' => $attack->attackerId,
            'targetId' => $attack->targetId,
            'canDecline' => !$this->resolver->mustDefend($board),
            'defenses' => $this->resolver->options($board),
        ];
    }

    /** Returns the defender's player id if they must answer again, null when the attack is over. */
    public function run(int $playerId, string $traitId, int $choice): ?int
    {
        $board = $this->loadFor($playerId);
        $this->flow->defend($board, $traitId, $choice);

        return $this->flow->proceed($board);
    }

    /** Uses no (more) defense: the animal is eaten. */
    public function decline(int $playerId): void
    {
        $board = $this->loadFor($playerId);
        if ($this->resolver->mustDefend($board)) {
            throw new RuleViolation(RuleViolation::DEFENSE_REQUIRED);
        }
        $this->flow->eat($board);
    }

    /** A defender who left the game. Returns like run(). */
    public function zombie(int $playerId): ?int
    {
        $board = $this->loadFor($playerId);
        $options = $this->resolver->options($board);
        if ($options !== [] && $options[0]->forced) {
            return $this->run($playerId, $options[0]->traitId, $options[0]->choices[0]);
        }
        $this->decline($playerId);

        return null;
    }

    private function loadFor(int $playerId): Board
    {
        $board = $this->boards->load();
        if ($board->attack === null) {
            throw new RuleViolation(RuleViolation::NO_ATTACK);
        }
        if ($this->resolver->defenderId($board) !== $playerId) {
            throw new RuleViolation(RuleViolation::NOT_DEFENDER);
        }

        return $board;
    }
}
