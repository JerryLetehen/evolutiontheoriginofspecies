<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;

/**
 * End of game points (docs/spec/01-overview.md): 2 per surviving animal, 1 per trait on it,
 * plus the trait's food modifier (Carnivorous and High Body Weight +1, Parasite +2).
 * Traits score for the owner of the animal that carries them (open-questions.md, item 37).
 * A pairwise trait scores once per card, not per animal (item 7).
 */
final class Scoring
{
    public const POINTS_PER_ANIMAL = 2;
    public const POINTS_PER_TRAIT = 1;

    /** @return array<int, int> player id => points */
    public function score(Board $board): array
    {
        $points = [];
        foreach ($board->players() as $playerId) {
            $total = 0;
            foreach ($board->animalsOf($playerId) as $animal) {
                $total += self::POINTS_PER_ANIMAL;
                foreach ($animal->traits() as $trait) {
                    $total += self::POINTS_PER_TRAIT + $trait->foodModifier;
                }
            }
            $total += self::POINTS_PER_TRAIT * count($board->linksOwnedBy($playerId));
            $points[$playerId] = $total;
        }

        return $points;
    }
}
