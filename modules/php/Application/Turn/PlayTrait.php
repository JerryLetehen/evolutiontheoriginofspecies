<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\AttachedTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Link;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\CardCatalog;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\PairTraitPlayed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\TraitPlayed;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\PlacementRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Development: play a card from the hand face up as a trait on an animal, or as a pairwise trait
 * between two own animals. The player picks the face (top or bottom). The pick is final.
 */
final class PlayTrait
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly CardZones $cards,
        private readonly EventBus $events,
        private readonly CardCatalog $catalog,
        private readonly PlacementRule $placement,
    ) {
    }

    /**
     * Legal targets for every card in the hand, for the client.
     *
     * @return array<int, array<string, list<int>>> card id => face => animal ids
     */
    public function options(int $playerId): array
    {
        $board = $this->boards->load();
        $out = [];
        foreach ($this->cards->hand($playerId) as $cardId) {
            $type = $this->cards->cardType($cardId);
            foreach (Face::cases() as $face) {
                $traitId = $this->catalog->playableTrait($type, $face);
                if ($traitId === null) {
                    continue;
                }
                $targets = $this->targets($board, $playerId, $traitId);
                if ($targets !== []) {
                    $out[$cardId][$face->value] = $targets;
                }
            }
        }

        return $out;
    }

    /**
     * Legal pairs for every pairwise card in the hand, for the client.
     * For a directed trait (Symbiosis) the first animal is the symbiont.
     *
     * @return array<int, array<string, array<int, list<int>>>> card id => face => first animal id => second animal ids
     */
    public function pairOptions(int $playerId): array
    {
        $board = $this->boards->load();
        $own = $board->animalsOf($playerId);
        $out = [];
        foreach ($this->cards->hand($playerId) as $cardId) {
            $type = $this->cards->cardType($cardId);
            foreach (Face::cases() as $face) {
                $traitId = $this->catalog->playableTrait($type, $face);
                if ($traitId === null) {
                    continue;
                }
                foreach ($own as $a) {
                    foreach ($own as $b) {
                        if ($this->placement->pairProblem($board, $playerId, $a, $b, $traitId) === null) {
                            $out[$cardId][$face->value][$a->id][] = $b->id;
                        }
                    }
                }
            }
        }

        return $out;
    }

    public function run(int $playerId, int $cardId, int $animalId, Face $face): void
    {
        [$type, $traitId] = $this->playable($playerId, $cardId, $face);

        $board = $this->boards->load();
        if (!$board->hasAnimal($animalId)) {
            throw new RuleViolation(RuleViolation::WRONG_ANIMAL);
        }
        $animal = $board->animal($animalId);
        $problem = $this->placement->problem($playerId, $animal, $traitId);
        if ($problem !== null) {
            throw new RuleViolation($problem);
        }

        $animal->attach(new AttachedTrait(
            $cardId,
            $type,
            $traitId,
            $face,
            $this->catalog->trait($traitId)->foodModifier,
            fedWhenUsed: $this->catalog->trait($traitId)->fedWhenUsed,
        ));
        $this->cards->toTrait($cardId, $animalId);
        $this->boards->save($board);

        $this->events->publish(new TraitPlayed($playerId, $animalId, $cardId, $type, $traitId, $face->value, $animal->foodNeed()));
    }

    /** Plays a pairwise trait between $animalA and $animalB. For Symbiosis, $animalA is the symbiont. */
    public function runPair(int $playerId, int $cardId, int $animalA, int $animalB, Face $face): void
    {
        [$type, $traitId] = $this->playable($playerId, $cardId, $face);

        $board = $this->boards->load();
        if (!$board->hasAnimal($animalA) || !$board->hasAnimal($animalB)) {
            throw new RuleViolation(RuleViolation::WRONG_ANIMAL);
        }
        $problem = $this->placement->pairProblem($board, $playerId, $board->animal($animalA), $board->animal($animalB), $traitId);
        if ($problem !== null) {
            throw new RuleViolation($problem);
        }

        $board->addLink(new Link($cardId, $type, $traitId, $face, $animalA, $animalB));
        $this->cards->toTrait($cardId, $animalA);
        $this->boards->save($board);

        $this->events->publish(new PairTraitPlayed($playerId, $cardId, $type, $traitId, $face->value, $animalA, $animalB, $this->catalog->trait($traitId)->directed));
    }

    /** @return array{string, string} card type and trait id */
    private function playable(int $playerId, int $cardId, Face $face): array
    {
        if (!in_array($cardId, $this->cards->hand($playerId), true)) {
            throw new RuleViolation(RuleViolation::CARD_NOT_IN_HAND);
        }
        $type = $this->cards->cardType($cardId);
        $traitId = $this->catalog->playableTrait($type, $face);
        if ($traitId === null) {
            throw new RuleViolation(RuleViolation::TRAIT_NOT_AVAILABLE);
        }

        return [$type, $traitId];
    }

    /** @return list<int> */
    private function targets(Board $board, int $playerId, string $traitId): array
    {
        $ids = [];
        foreach ($board->animals() as $animal) {
            if ($this->placement->problem($playerId, $animal, $traitId) === null) {
                $ids[] = $animal->id;
            }
        }

        return $ids;
    }
}
