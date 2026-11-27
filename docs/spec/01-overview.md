# 01 - Overview

## Goal

Each player grows a population of animals. Animals get traits. Food is limited. Animals that are not fed die. The player with the most victory points (VP) after the last turn wins.

## Players

- 2 to 8 players.
- 2-4 players use one set (84 cards). 5-8 players use two sets (168 cards). Decided by the owner. See 07-cards.md.
- Food bank size depends on the player count (see 02-game-loop.md).

## Terms

| Term | Meaning |
|---|---|
| Card | One physical card. It has a top trait and may have a bottom trait. |
| Animal | A card played back side up (the animal picture shows). Its traits are not visible. Needs 1 food by itself. |
| Trait | A card played front side up, tucked under the animal or under its last trait, and shifted so the chosen trait stays visible. The chosen face is final. A pairwise trait sits between the two animals. |
| Pairwise trait | A trait played on two animals at once: Communication, Cooperation, Symbiosis. |
| Food bank | Red tokens in the middle for this turn. Size is set by dice. |
| Red token | Food from the food bank. |
| Blue token | Extra food from trait effects. Counts like red for feeding. |
| Yellow token | Fat token. Stored on a Fat Tissue trait. |
| FED | An animal with food tokens equal to its food need. |
| Food need | `1 + sum of food modifiers of its traits`. |
| Discard pile | One per player. Its owner may look at it. Others may not. |
| First player | Starts every phase of the turn. Rotates clockwise each turn. |

## Food need modifiers

| Trait | Modifier |
|---|---|
| Carnivorous | +1 |
| High Body Weight | +1 |
| Parasite | +2 |

Example: an animal with High Body Weight and a Parasite needs 1 + 1 + 2 = 4 tokens.

## Setup

1. Build the deck: one set for 2-4 players, two sets for 5-8. Shuffle.
2. Deal 6 cards to each player. This is the hand.
3. Place the deck in the middle. Place the food tokens near it.
4. BGA picks the first player. The game does not roll dice for this.

## Victory points

Counted once, after the extinction phase of the last turn. Only surviving animals count.

| Source | VP |
|---|---|
| Each surviving animal | +2 |
| Each trait on a surviving animal | +1 |
| Carnivorous or High Body Weight | +1 extra |
| Parasite | +2 extra |

The extra VP always equals the trait's food modifier. The rules PDF ties them: points for "traits which increase food requirements".

Pairwise traits: 1 VP per card, counted once (open-questions.md, item 7). A pairwise trait dies with either animal, so it only scores when both animals survive.
Fat tokens do not score.

Tie break: more cards in the discard pile wins. If still tied, share the win.

## Per-player information

- Hand: private.
- Animals: public, shown back side up. The front of the card is never shown to anyone, the owner included. It has no game effect.
- Traits: public, shown front side up with the chosen trait visible.
- Discard pile: cards lie back side up. Only the owner may look.
- Own discard pile: private to its owner. BGA shows others only a card count.
- Deck: hidden. Show the card count.
