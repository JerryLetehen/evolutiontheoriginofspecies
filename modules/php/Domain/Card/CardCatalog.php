<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Card;

use InvalidArgumentException;

/**
 * All card and trait data of the game, plus which traits are switched on.
 * Slices switch traits on one by one (docs/spec/12-implementation-plan.md). A card face whose
 * trait is off cannot be played as a trait. Any card can always be played as an animal.
 */
final class CardCatalog
{
    /**
     * Card with no traits, only playable as an animal. It was the deck filler until slice 8 and is never
     * dealt now. Kept so Studio tables started before slice 8 and test fakes still load.
     */
    public const BLANK = 'blank';

    /** @var array<string, CardDefinition> */
    private array $cards = [];

    /** @var array<string, TraitDefinition> */
    private array $traits = [];

    /** @var array<string, true> */
    private array $enabled = [];

    /**
     * @param list<CardDefinition>  $cards
     * @param list<TraitDefinition> $traits
     * @param list<string>          $enabledTraits
     */
    public function __construct(array $cards, array $traits, array $enabledTraits)
    {
        foreach ($traits as $trait) {
            if (isset($this->traits[$trait->id])) {
                throw new InvalidArgumentException("Trait {$trait->id} is defined twice");
            }
            $this->traits[$trait->id] = $trait;
        }
        foreach ($cards as $card) {
            if (isset($this->cards[$card->id])) {
                throw new InvalidArgumentException("Card {$card->id} is defined twice");
            }
            foreach ([$card->top, $card->bottom] as $traitId) {
                if ($traitId !== null && !isset($this->traits[$traitId])) {
                    throw new InvalidArgumentException("Card {$card->id} uses unknown trait $traitId");
                }
            }
            $this->cards[$card->id] = $card;
        }
        foreach ($enabledTraits as $traitId) {
            $this->trait($traitId);
            $this->enabled[$traitId] = true;
        }
    }

    public function card(string $id): CardDefinition
    {
        if ($id === self::BLANK) {
            return new CardDefinition(self::BLANK, null, null, 0);
        }

        return $this->cards[$id] ?? throw new InvalidArgumentException("Unknown card $id");
    }

    public function trait(string $id): TraitDefinition
    {
        return $this->traits[$id] ?? throw new InvalidArgumentException("Unknown trait $id");
    }

    public function isEnabled(string $traitId): bool
    {
        return isset($this->enabled[$traitId]);
    }

    /** The enabled trait on this face of the card, or null. */
    public function playableTrait(string $cardId, Face $face): ?string
    {
        $traitId = $this->card($cardId)->traitAt($face);

        return $traitId !== null && $this->isEnabled($traitId) ? $traitId : null;
    }

    /** @return list<CardDefinition> cards with at least one enabled face */
    public function playableCards(): array
    {
        return array_values(array_filter(
            $this->cards,
            fn (CardDefinition $c): bool => $this->playableTrait($c->id, Face::Top) !== null
                || $this->playableTrait($c->id, Face::Bottom) !== null
        ));
    }

    /** @return list<CardDefinition> */
    public function allCards(): array
    {
        return array_values($this->cards);
    }
}
