# 06 - Testing

## Layers

| Layer | Tool | What we test |
|---|---|---|
| Domain | PHPUnit, no BGA | Every trait, attack pipeline, feeding, scoring, extinction |
| Application | PHPUnit with fake repositories | Use cases and input checks |
| States | BGA Studio manual tests | State flow, zombie, undo |
| Client | Manual in Studio | Layout, prompts |

Domain tests must not need a database. Dice are injected (`Dice` port), so tests set exact rolls.

## Rules for tests

- One test class per trait. One test per rule sentence on the card.
- Name tests by behavior: `testCarnivorousCannotAttackCamouflageWithoutSharpVision`.
- Build game situations with small helper builders, not copy-pasted setup.
- Every bug fix adds a test first.
- Extension tests sit with the extension and run with `BaseGame` plus that extension.

## Scenarios as data (portability)

Rule scenarios are stored as JSON files in `tests/scenarios/`, not only as PHP code. A PHPUnit runner loads each file and runs it on the Domain.

Each file has:

- `setup`: extensions, player count, cards, animals, traits, dice rolls (all fixed).
- `actions`: the list of player actions in order.
- `expect`: the exact `DomainEvent` list (names and data) and the final state.

Why: any later implementation (own server, TS port) must pass the same files. Do not put rules into a test only as PHP code when a scenario file can express it. Event names and ids in these files never change (see `09-analytics.md`).

## Acceptance scenario: the first turn

From `docs/rules/how_to_make_first_turn.pdf`. Two players: Alex and Dan. Each has 6 cards. Alex starts.

Development:

1. Alex plays card 1 as an animal.
2. Dan plays card 1 as an animal.
3. Alex adds Poisonous to his animal.
4. Dan plays Communication on both his animals (after a second animal).
5. Dan adds Camouflage to one animal to defend it from a Carnivorous.
6. Alex plays a third animal and adds Carnivorous to his poisonous animal.
7. Dan adds Grazing to his camouflaged animal, and Fat Tissue to another.
8. Alex passes and keeps one card.

Food bank: Alex rolls. 2 players, so die + 2. In the PDF the bank is 6 tokens.

Feeding (the expected results the test must check):

1. Alex takes a token and puts it on a Fat Tissue animal.
2. Dan takes a token for an animal. Communication gives the linked animal a token too.
3. Alex uses Carnivorous on one of Dan's animals. It is eaten. Alex's animal gets 2 blue.
4. Dan loses the eaten animal, its traits and its tokens.
5. Dan converts tokens on the survivor into fat, using Grazing to cut the bank.
6. Bank runs out.

Extinction and draw:

- Alex loses one animal that is not FED.
- Fat tokens stay on cards. All other tokens are removed.
- Alex draws 3 cards. Dan draws 2. (1 + surviving animals.)
- Dan is the first player next turn.

The test must fix every card and die roll so the result is the same each run. The exact card list comes from the PDF; we will transcribe it into a fixture file `tests/fixtures/first_turn.php` when we write the test.

## Other scenarios to cover

- Running: rolls 1-3 fail, 4-6 survive, and attacker is locked for the turn.
- Mimicry: redirect to an edible animal. No edible animal means it cannot be used.
- Tail Loss: attacker gets 1 blue, defender loses a trait.
- Symbiosis: protected animal cannot be attacked, and gets food only after the symbiont is FED.
- Scavenger: only one scavenger gets the blue, starting from the attacker's owner, clockwise.
- Hibernation: not two turns in a row, not in the last turn.
- Last turn: the deck runs out, one more turn, then scoring.
- Player with no animals and no hand draws 6.
- Tie break by discard pile size.
- Zombie player passes in every phase.
