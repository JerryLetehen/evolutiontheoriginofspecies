# 06 - Testing

## Running the tests

PHPUnit needs Composer (`brew install composer`). Then, in the project root:

```
composer install
tools/test
```

`tools/test` runs PHPUnit on PHP 8.4 (the BGA version), even when the default `php` is newer. `composer.json` pins the platform to 8.4 so dependencies stay compatible.

`vendor/` and `.phpunit.cache/` are ignored by git and SFTP. Tests live in `tests/`. Fakes for the ports (`FixedDice`, `InMemoryBoardRepository`, `RecordingEventBus`) are in `tests/Support/`.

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
- Mimicry: an attack on the animal is redirected to another of the owner's animals that the attacker can legally eat. The owner picks which. Mimicry is then used up for the turn. A second attack on it the same turn is not redirected.
- Mimicry with no legal target: the attack stays on the animal and Mimicry is not used up. A later attack the same turn may redirect.
- Mimicry and Running on one animal: Mimicry first (if unused), then Running.
- Two animals with Mimicry: the attack on A goes to B, B sends it back to A, A is attacked.
- Tail Loss: attacker gets 1 blue, defender loses a trait.
- Symbiosis: protected animal cannot be attacked, and gets food only after the symbiont is FED.
- Scavenger: only one scavenger gets the blue, starting from the attacker's owner, clockwise.
- Hibernation: not two turns in a row, not in the last turn. Does not end the turn.
- Piracy: used with taking a red token, or with an attack. Fat conversion is not allowed in the same turn. After Piracy with no take-food or attack possible, the turn ends. The game takes a red token from the victim first.
- Grazing: does not end the turn. Cannot replace taking food while an unfed animal can take food.
- Symbiosis with Cooperation on the same pair: the symbiont gets a token and is FED, then the protected animal gets its blue. If the symbiont is not FED, that blue is lost.
- Parasite points go to the owner of the animal that carries it.
- Last turn: scoring comes right after extinction, with no draw phase.
- Fat, manual: the player turns fat into blue tokens instead of taking red.
- Fat, automatic: bank empty, no other action, unfed animal with enough fat: converted, only what is needed.
- Fat, not enough: the fat cannot make the animal FED, so nothing is converted and the animal dies.
- Last turn: the deck runs out, one more turn, then scoring.
- Player with no animals and no hand draws 6.
- Tie break by discard pile size.
- Zombie player passes in every phase.
