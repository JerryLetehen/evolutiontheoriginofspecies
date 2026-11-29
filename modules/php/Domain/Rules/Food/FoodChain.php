<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Link;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Gives a food token to an animal and runs the pairwise links (docs/spec/03-traits.md, Communication,
 * Cooperation). Every place that gives food uses it, so links and food gates always apply.
 *
 * Per original token (one wave):
 * - each link fires at most once, and only when its partner can take the token now. A link that could
 *   not fire stays ready, so it may fire later in the wave (for example after the symbiont is FED);
 * - links run in the order of the share rules (Communication before Cooperation), then in play order;
 * - a once-per-animal trait (Cooperation) gives each animal at most one token. The first animal counts
 *   as having one, so the token never comes back to it (open-questions.md, items 5, 49);
 * - a red token comes from the food bank. When more links want one than the bank has, the owner picks
 *   (item 48): the wave stops and waits. A partner that cannot take a red token leaves it in the bank.
 */
final class FoodChain
{
    /** @var list<FoodShareRule> */
    private array $rules;

    /** @param list<FoodShareRule>|null $rules null = the base game rules */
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

    /**
     * Gives one token. A red token must already be taken from the food bank by the caller.
     * If the animal cannot take it, it is lost and no link fires.
     */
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

    /** @return list<int> animal ids the owner may pick from while the wave waits */
    public function choices(Board $board, ShareWave $wave): array
    {
        $current = $wave->current;
        if ($current === null) {
            return [];
        }

        return array_map(
            static fn (int $cardId): int => self::link($board, $cardId)->partnerOf($current[0]),
            $wave->choice,
        );
    }

    /** The owner picked the animal that gets the next red token. Goes on with the wave. */
    public function resume(Board $board, ShareWave $wave, int $animalId): FoodWave
    {
        $current = $wave->current;
        $linkId = null;
        foreach ($wave->choice as $cardId) {
            if ($current !== null && self::link($board, $cardId)->partnerOf($current[0]) === $animalId) {
                $linkId = $cardId;
            }
        }
        if ($current === null || $linkId === null) {
            throw new RuleViolation(RuleViolation::WRONG_ANIMAL);
        }

        $wave->choice = [];
        $given = [];
        $this->fire($board, $wave, $this->rules[$wave->ruleIndex], self::link($board, $linkId), $current[0], $given);

        return $this->run($board, $wave, $given);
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
                $wave->ruleIndex = 0;
            }
            [$animalId, $red] = $wave->current;

            for (; $wave->ruleIndex < count($this->rules); $wave->ruleIndex++) {
                $rule = $this->rules[$wave->ruleIndex];
                if (!$rule->triggeredBy($red) || !$board->hasAnimal($animalId)) {
                    continue;
                }
                $ready = $this->ready($board, $wave, $rule, $animalId);
                if ($rule->givesRed()) {
                    if ($board->foodBank <= 0) {
                        continue;
                    }
                    if (count($ready) > $board->foodBank) {
                        $wave->choice = array_map(static fn (Link $l): int => $l->cardId, $ready);

                        return new FoodWave($given, $wave);
                    }
                }
                foreach ($ready as $link) {
                    $this->fire($board, $wave, $rule, $link, $animalId, $given);
                }
            }
            $wave->current = null;
        }
    }

    /** @return list<Link> links of this trait from the animal that may fire now */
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
