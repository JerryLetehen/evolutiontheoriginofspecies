<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Traits\Piracy;

/**
 * @see docs/spec/open-questions.md items 11, 35, 36
 * @see docs/spec/open-questions.md item 52
 */
final class PiracyAction implements FreeAction
{
    public function __construct(
        private readonly FoodGate $gate = new FoodGate(),
    ) {
    }

    public function traitId(): string
    {
        return Piracy::ID;
    }

    /** @return array<int, list<int>> */
    public function options(Board $board, int $playerId): array
    {
        $victims = array_values(array_filter(
            $board->animals(),
            static fn ($a): bool => $a->food() > 0 && !$a->isFed(),
        ));
        $out = [];
        foreach ($board->animalsOf($playerId) as $pirate) {
            $trait = $pirate->trait(Piracy::ID);
            if ($trait === null || $trait->used || !$this->gate->canReceive($board, $pirate)) {
                continue;
            }
            $ids = [];
            foreach ($victims as $victim) {
                if ($victim->id !== $pirate->id) {
                    $ids[] = $victim->id;
                }
            }
            if ($ids !== []) {
                $out[$pirate->id] = $ids;
            }
        }

        return $out;
    }

    public function available(Board $board, int $playerId): bool
    {
        return $this->options($board, $playerId) !== [];
    }

    public function apply(Board $board, int $playerId, int $pirateId, int $victimId): array
    {
        if (!in_array($victimId, $this->options($board, $playerId)[$pirateId] ?? [], true)) {
            throw new RuleViolation(RuleViolation::ACTION_NOT_ALLOWED);
        }
        $trait = $board->animal($pirateId)->trait(Piracy::ID);
        $trait->used = true;
        $red = $board->animal($victimId)->loseToken();
        $board->act->flag(FeedingOptions::CLOSE_WITH_FOOD_OR_ATTACK);

        return [$trait->cardId, $red];
    }
}
