<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Every food token goes through here, so pairwise links can pass it on.
 *
 * An animal that got food in this chain may fire its unused links. Each link fires at most once per
 * chain. One possible move fires by itself; with two or more the owner picks (FoodWave::$pending).
 *
 * @see docs/spec/03-traits.md
 * @see docs/spec/open-questions.md items 5, 48, 49
 */
final class FoodChain
{
    /** @var array<string, FoodShareRule> */
    private array $rules = [];

    /** @param list<FoodShareRule>|null $rules */
    public function __construct(
        private readonly FoodGate $gate = new FoodGate(),
        ?array $rules = null,
    ) {
        foreach ($rules ?? BaseGame::foodShareRules() as $rule) {
            $this->rules[$rule->traitId()] = $rule;
        }
    }

    public function gate(): FoodGate
    {
        return $this->gate;
    }

    /** $tokens arrive together (an eaten animal gives 2), so each link carries all of them. */
    public function give(Board $board, int $animalId, bool $red, int $tokens = 1): FoodWave
    {
        $animal = $board->animal($animalId);
        $given = [];
        $got = 0;
        for ($i = 0; $i < $tokens; $i++) {
            if ($this->gate->canReceive($board, $animal)) {
                $given[] = new FoodGiven($animalId, $animal->ownerId, $red, $animal->receive($red), $board->foodBank);
                $got++;
            } else {
                $given[] = new FoodGiven($animalId, $animal->ownerId, $red, 'lost', $board->foodBank);
            }
        }
        if ($got === 0) {
            return new FoodWave($given);
        }

        return $this->run($board, ShareWave::start($animal->ownerId, $animalId, $got, $red), $given);
    }

    /**
     * Moves in a stable order: by trait (Communication first), then by link, then A to B before B to A.
     *
     * @return list<ShareMove>
     */
    public function moves(Board $board, ShareWave $wave): array
    {
        $out = [];
        foreach ($this->rules as $traitId => $rule) {
            foreach ($board->links() as $link) {
                if ($link->traitId !== $traitId || $wave->isUsed($link->cardId)) {
                    continue;
                }
                foreach ([[$link->animalA, $link->animalB], [$link->animalB, $link->animalA]] as [$from, $to]) {
                    if ($this->canFire($board, $wave, $rule, $from, $to)) {
                        $out[] = new ShareMove($link->cardId, $traitId, $from, $to);
                    }
                }
            }
        }

        return $out;
    }

    public function pick(Board $board, ShareWave $wave, int $linkCardId, int $toAnimalId): FoodWave
    {
        foreach ($this->moves($board, $wave) as $move) {
            if ($move->linkCardId === $linkCardId && $move->toAnimalId === $toAnimalId) {
                $given = [];
                $this->fire($board, $wave, $move, $given);

                return $this->run($board, $wave, $given);
            }
        }
        throw new RuleViolation(RuleViolation::NO_SHARE);
    }

    /** @param list<FoodGiven> $given */
    private function run(Board $board, ShareWave $wave, array $given): FoodWave
    {
        while (true) {
            $moves = $this->moves($board, $wave);
            if ($moves === []) {
                return new FoodWave($given);
            }
            if (count($moves) > 1) {
                return new FoodWave($given, $wave);
            }
            $this->fire($board, $wave, $moves[0], $given);
        }
    }

    private function canFire(Board $board, ShareWave $wave, FoodShareRule $rule, int $fromId, int $toId): bool
    {
        if (!$wave->hasFood($fromId) || !$rule->triggeredBy($wave->gotRed($fromId))) {
            return false;
        }
        if (!$board->hasAnimal($fromId) || !$board->hasAnimal($toId)) {
            return false;
        }
        if ($rule->givesRed() && $board->foodBank <= 0) {
            return false;
        }

        return $this->gate->canReceive($board, $board->animal($toId));
    }

    /** @param list<FoodGiven> $given */
    private function fire(Board $board, ShareWave $wave, ShareMove $move, array &$given): void
    {
        $red = $this->rules[$move->traitId]->givesRed();
        $partner = $board->animal($move->toAnimalId);
        $tokens = $red ? 1 : $wave->carry($move->fromAnimalId);
        $got = 0;
        for ($i = 0; $i < $tokens && $this->gate->canReceive($board, $partner); $i++) {
            if ($red) {
                $board->foodBank--;
            }
            $outcome = $partner->receive($red);
            $got++;
            $given[] = new FoodGiven($partner->id, $partner->ownerId, $red, $outcome, $board->foodBank, $move->traitId, $move->linkCardId, $move->fromAnimalId);
        }
        $wave->use($move->linkCardId);
        $wave->feed($partner->id, $got, $red);
    }
}
