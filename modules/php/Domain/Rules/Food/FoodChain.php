<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Link;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * @see docs/spec/03-traits.md
 * @see docs/spec/open-questions.md item 48
 * @see docs/spec/open-questions.md items 5, 49
 */
final class FoodChain
{
    /** @var list<FoodShareRule> */
    private array $rules;

    /** @param list<FoodShareRule>|null $rules */
    public function __construct(
        private readonly FoodGate $gate = new FoodGate(),
        ?array $rules = null,
    ) {
        $this->rules = $rules ?? BaseGame::foodShareRules();
    }

    public function gate(): FoodGate
    {
        return $this->gate;
    }

    public function give(Board $board, int $animalId, bool $red): FoodWave
    {
        $animal = $board->animal($animalId);
        if (!$this->gate->canReceive($board, $animal)) {
            return new FoodWave([new FoodGiven($animalId, $animal->ownerId, $red, 'lost', $board->foodBank)]);
        }
        $first = new FoodGiven($animalId, $animal->ownerId, $red, $animal->receive($red), $board->foodBank);

        $wave = ShareWave::start($animalId, $red);
        foreach ($this->rules as $rule) {
            if ($rule->oncePerAnimal()) {
                $wave->markGot($rule->traitId(), $animalId);
            }
        }

        return $this->run($board, $wave, [$first]);
    }

    /** @return list<int> */
    public function choices(Board $board, ShareWave $wave): array
    {
        $current = $wave->current;
        if ($current === null || $wave->choiceKind !== ShareWave::PICK_ANIMAL) {
            return [];
        }

        return array_map(
            static fn (int $cardId): int => self::link($board, $cardId)->partnerOf($current[0]),
            $wave->choice,
        );
    }

    /** @return list<string> */
    public function orderChoices(ShareWave $wave): array
    {
        if ($wave->choiceKind !== ShareWave::PICK_ORDER) {
            return [];
        }

        return array_map(fn (int $i): string => $this->rules[$i]->traitId(), $wave->choice);
    }

    public function resume(Board $board, ShareWave $wave, int $animalId): FoodWave
    {
        $current = $wave->current;
        $linkId = null;
        if ($current !== null && $wave->choiceKind === ShareWave::PICK_ANIMAL) {
            foreach ($wave->choice as $cardId) {
                if (self::link($board, $cardId)->partnerOf($current[0]) === $animalId) {
                    $linkId = $cardId;
                }
            }
        }
        if ($current === null || $linkId === null || $wave->active === null) {
            throw new RuleViolation(RuleViolation::WRONG_ANIMAL);
        }

        $wave->clearChoice();
        $given = [];
        $this->fire($board, $wave, $this->rules[$wave->active], self::link($board, $linkId), $current[0], $given);

        return $this->run($board, $wave, $given);
    }

    public function resumeOrder(Board $board, ShareWave $wave, string $traitId): FoodWave
    {
        $index = null;
        if ($wave->choiceKind === ShareWave::PICK_ORDER) {
            foreach ($wave->choice as $i) {
                if ($this->rules[$i]->traitId() === $traitId) {
                    $index = $i;
                }
            }
        }
        if ($index === null) {
            throw new RuleViolation(RuleViolation::NO_SHARE);
        }

        $wave->clearChoice();
        $wave->active = $index;

        return $this->run($board, $wave, []);
    }

    /** @param list<FoodGiven> $given */
    private function run(Board $board, ShareWave $wave, array $given): FoodWave
    {
        while (true) {
            if ($wave->current === null) {
                if ($wave->queue === []) {
                    return new FoodWave($given);
                }
                $wave->current = array_shift($wave->queue);
                $wave->remaining = array_keys($this->rules);
                $wave->active = null;
            }
            [$animalId, $red] = $wave->current;

            if ($wave->active === null) {
                $firing = array_values(array_filter(
                    $wave->remaining,
                    fn (int $i): bool => $this->wouldFire($board, $wave, $this->rules[$i], $animalId, $red),
                ));
                if ($firing === []) {
                    $wave->current = null;
                    continue;
                }
                if (count($firing) > 1) {
                    $wave->choiceKind = ShareWave::PICK_ORDER;
                    $wave->choice = $firing;

                    return new FoodWave($given, $wave);
                }
                $wave->active = $firing[0];
            }

            $rule = $this->rules[$wave->active];
            $ready = $this->ready($board, $wave, $rule, $animalId);
            if ($rule->givesRed()) {
                $ready = $board->foodBank > 0 ? $ready : [];
                if (count($ready) > $board->foodBank) {
                    $wave->choiceKind = ShareWave::PICK_ANIMAL;
                    $wave->choice = array_map(static fn (Link $l): int => $l->cardId, $ready);

                    return new FoodWave($given, $wave);
                }
            }
            foreach ($ready as $link) {
                $this->fire($board, $wave, $rule, $link, $animalId, $given);
            }
            $wave->remaining = array_values(array_diff($wave->remaining, [$wave->active]));
            $wave->active = null;
        }
    }

    private function wouldFire(Board $board, ShareWave $wave, FoodShareRule $rule, int $animalId, bool $red): bool
    {
        if (!$rule->triggeredBy($red) || !$board->hasAnimal($animalId)) {
            return false;
        }
        if ($rule->givesRed() && $board->foodBank <= 0) {
            return false;
        }

        return $this->ready($board, $wave, $rule, $animalId) !== [];
    }

    /** @return list<Link> */
    private function ready(Board $board, ShareWave $wave, FoodShareRule $rule, int $animalId): array
    {
        $out = [];
        foreach ($board->linksOf($animalId) as $link) {
            if ($link->traitId !== $rule->traitId() || $wave->isUsed($link->cardId)) {
                continue;
            }
            $partner = $link->partnerOf($animalId);
            if ($rule->oncePerAnimal() && $wave->hasGot($rule->traitId(), $partner)) {
                continue;
            }
            if ($this->gate->canReceive($board, $board->animal($partner))) {
                $out[] = $link;
            }
        }

        return $out;
    }

    /** @param list<FoodGiven> $given */
    private function fire(Board $board, ShareWave $wave, FoodShareRule $rule, Link $link, int $fromId, array &$given): void
    {
        $partner = $board->animal($link->partnerOf($fromId));
        $red = $rule->givesRed();
        if ($red) {
            $board->foodBank--;
        }
        $outcome = $partner->receive($red);
        $wave->usedLinks[] = $link->cardId;
        if ($rule->oncePerAnimal()) {
            $wave->markGot($rule->traitId(), $partner->id);
        }
        $wave->queue[] = [$partner->id, $red];
        $given[] = new FoodGiven($partner->id, $partner->ownerId, $red, $outcome, $board->foodBank, $rule->traitId(), $link->cardId, $fromId);
    }

    private static function link(Board $board, int $cardId): Link
    {
        foreach ($board->links() as $link) {
            if ($link->cardId === $cardId) {
                return $link;
            }
        }
        throw new RuleViolation(RuleViolation::WRONG_ANIMAL);
    }
}
