<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Event;

/**
 * A feeding turn ended and the traits the player used in it (Grazing) are ready again.
 *
 * @see docs/spec/open-questions.md item 30
 */
final readonly class TraitsRecovered implements DomainEvent
{
    /** @param list<int> $cardIds */
    public function __construct(
        public int $playerId,
        public array $cardIds,
    ) {
    }

    public function name(): string
    {
        return 'traits_recovered';
    }

    public function data(): array
    {
        return ['player_id' => $this->playerId, 'card_ids' => $this->cardIds];
    }
}
