<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Phase;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\DevelopmentRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/** Development: pass, unless the player must still play a card. */
final class PassDevelopment
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly CardZones $cards,
        private readonly DevelopmentRule $rule,
        private readonly PassPlayer $pass,
    ) {
    }

    public function mustPlay(int $playerId): bool
    {
        return $this->rule->mustPlay($this->boards->load(), $playerId, $this->cards->handCount($playerId));
    }

    public function run(int $playerId): void
    {
        if ($this->mustPlay($playerId)) {
            throw new RuleViolation(RuleViolation::MUST_PLAY_CARD);
        }
        $this->pass->run($playerId, Phase::Development);
    }
}
