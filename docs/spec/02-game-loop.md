# 02 - Game Loop

## Turn

```
NewTurn
  -> Development   (rounds, clockwise from first player)
  -> RollFoodBank
  -> Feeding       (rounds, clockwise from first player)
  -> Extinction
  -> DrawCards     -> NewTurn
  (in the last turn, Extinction goes to EndScore and skips DrawCards)
```

The first player moves one seat clockwise at `NewTurn`.

## Phase 1: Development

- Players act in rounds. Each round, each player who has not passed does one action, in turn order.
- Actions:
  - Play a card as an animal (back side up), it goes to the right of your last animal. There is no choice of place (owner, 2026-12-03).
  - Play a card as a trait on one of your animals. If the card has two traits, pick one. The pick is final.
  - Play a pairwise trait on two of your animals.
  - Play Parasite on an opponent's animal.
  - Pass.
- A player with no cards must pass.
- A player with no animals and at least one card must play a card before they may pass. This differs from the printed rules (open-questions.md, item 38).
- Pass is final for this phase.
- The phase ends when all players have passed.

Placement rules:

- Only on your own animals. Exception: Parasite, only on an opponent's animal.
- An animal cannot have two traits of the same type. Exceptions: Fat Tissue and pairwise traits.
- The same pairwise trait cannot be played twice on the same pair of animals.
- Scavenger cannot be played on a Carnivorous animal. Carnivorous cannot be played on a Scavenger animal.

## Phase 2: Food bank

The first player rolls.

Put that many red tokens in the middle. Extensions may change the size (see 04-extensions.md).

Food bank size by player count, as data: `dice` and `bonus`. Size = sum of `dice` dice + `bonus`. For 2 players the roll is 1 die.

| Players | dice | bonus |
|---|---|---|
| 2 | 1 | 2 |
| 3 | 2 | 0 |
| 4 | 2 | 2 |
| 5 | 3 | 2 |
| 6 | 3 | 4 |
| 7 | 4 | 2 |
| 8 | 4 | 4 |

## Phase 3: Feeding

Players act in rounds, clockwise from the first player. Each round, each player who has not passed does one action.

Actions:

Closing actions (they end your turn):

1. Take one red token from the food bank and put it on one of your animals that is not FED.
2. Attack with a Carnivorous (instead of taking a token).
3. Convert fat tokens of one animal into blue tokens (instead of taking a token).

Free actions (your turn goes on, then you do a closing action or skip the round):

- Grazing: destroy one red token from the bank.
- Piracy: take a token from another unfed animal. Use it together with taking a red token or with an attack. A turn with Piracy cannot close with fat conversion. If neither take food nor attack is possible after Piracy, the turn ends.
- Hibernation: the animal counts as FED.

After a closing action the turn stays open only for Grazing. The player then presses End turn (or the turn ends by itself when no Grazing is possible). End turn does not pass: the player acts again next round.

4. Skip round (only when you have no forced action). It is not a Pass: you play again next round.

There is no Pass button in this phase (open-questions.md, item 56). The game passes a player who has no useful move.

Decided in open-questions.md, item 35.

Rules:

- A FED animal gets no more tokens, except into an empty Fat Tissue.
- If the food bank is empty, a player can still use traits that need no bank food.
- Fat conversion is manual: the player takes fat tokens from one animal and turns them into blue tokens, instead of taking a red token (a closing action; it may replace a forced take). Automatic: when the feeding phase ends, every unfed animal of theirs with enough fat to become FED uses just the fat it needs. No prompt. The log says the animal ate its fat. See open-questions.md, items 27 and 33.
- Pairwise traits trigger when their conditions are met (see 03-traits.md). Their effects are part of the action that caused them.
- A player must act while they have a possible action. If the bank has a red token and the player has an unfed animal, they must take food. A player may skip the round only when they have no forced action. Taking food for an empty Fat Tissue of a FED animal is optional, and so is attacking. A player with no possible action is passed by the game. Edge cases: open-questions.md, item 34.
- The phase ends when every player has been passed by the game (no useful move), or when every player still in the phase skipped the round in a row (item 56).
- Grazing is offered only if some player still in the phase has an animal that can take a red token.
- At the end, remove the leftover red tokens from the bank.

### Attack (Carnivorous)

1. The attacker picks a target. The target must pass every attack check (see 03-traits.md, "Attack pipeline").
2. The defender may react: Running, Mimicry, Tail Loss.
3. If the target is eaten: the attacker gets 2 blue tokens. The target, its traits and its pairwise links go to the discard pile of the target's owner.
4. Then other traits may react (Scavenger, Poisonous mark).

One Carnivorous trait use per animal per turn. One Carnivorous use per player per feeding round.

A fully FED Carnivorous animal with no empty Fat Tissue cannot attack.

## Phase 4: Extinction

1. Every animal that is not FED dies, even if it holds fat tokens. Fat is never converted here. It is converted by hand during feeding, or automatically at the end of a player's feeding actions (open-questions.md, item 27). Its traits and links go to its owner's discard pile.
2. Every animal marked by Poisonous (it ate a poisonous animal this turn) dies.

## Phase 5: Draw

- The first player deals one card at a time, clockwise.
- Each player gets `1 + surviving animals` cards. If the deck runs out, players get fewer.
- A player with no animals and an empty hand gets 6 cards instead.
- Then remove all food tokens from cards, except fat tokens. Reset the "used" mark on all traits (see 03-traits.md, timing details).

## End of game

- When the deck is empty after the draw phase, the next turn is the last turn (open-questions.md, item 9).
- After the extinction phase of the last turn, count VP and finish.
- Hibernation cannot be used in the last turn.

## BGA state machine (proposed)

Diagram and pseudocode for every state: 10-design-and-pseudocode.md.

IDs 1 and 99 are reserved by BGA.

| ID | State class | Type | Job |
|---|---|---|---|
| 10 | `NewTurn` | GAME | Rotate first player. Reset pass flags and poison marks. |
| 20 | `Development` | ACTIVE_PLAYER | Play card or pass. |
| 21 | `NextDevelopmentPlayer` | GAME | Next player who has not passed, or go to food bank. |
| 30 | `RollFoodBank` | GAME | Roll dice, set bank size. |
| 40 | `Feeding` | ACTIVE_PLAYER | Take food, use trait, or skip the round. |
| 41 | `NextFeedingPlayer` | GAME | Next player who has not passed, or go to extinction. |
| 42 | `AttackResponse` | ACTIVE_PLAYER (defender) | Defender picks the Mimicry target, uses Running, or picks the Tail Loss trait. |
| 43 | `ShareFood` | ACTIVE_PLAYER (owner of the linked animals) | Pairwise food pick (open-questions.md, items 48, 58): two or more pairwise links can fire, so the owner picks the next link and its direction. Entered from take food, Piracy, an attack or Tail Loss reward, or a Scavenger token. The active player changes to the owner when it is someone else, and the game goes on from `NextFeedingPlayer` (or `Feeding` after Piracy) when no pick is left. |
| 50 | `Extinction` | GAME | Kill unfed and poisoned. Go to `EndScore` in the last turn, else `DrawCards`. |
| 60 | `DrawCards` | GAME | Deal cards. Clear food tokens and used marks. Set the last-turn flag if the deck is empty. |
| 98 | `EndScore` | GAME | Count VP, then go to 99. |

Rules for state classes:

- A state class only checks input, calls a service, and returns the next state. Rules live in the domain layer (05-architecture.md).
- Every `act*` method checks all input.
- Every active state has a `zombie()` method. In `AttackResponse` it uses every defense in the configured order, each with the first legal choice (open-questions.md, items 15, 45). In other states it passes if passing is allowed, otherwise it takes the simplest legal action.
- `getArgs()` returns what the client needs: legal cards, legal targets, food left.

### Pass tracking

Store `passed` per player and per phase in globals. Reset in `NewTurn` (development) and when entering feeding.

### Interrupts

`AttackResponse` is entered from `Feeding`. The active player changes to the defender. After the defender decides, the game returns to `Feeding` for the attacker's next round. Every defense that can be used must be used. Mimicry comes first. The defender chooses the order of Running and Tail Loss, and the trait Tail Loss drops. Decided: open-questions.md, item 14 (changed 2026-11-28: no "use no defense"). Only the die roll of Running is automatic: the server rolls. If there is nothing to choose (no defense, or one defense with one choice), the state is skipped.

### Who decides, by trait

| Kind | Traits | Who decides |
|---|---|---|
| Always on, no choice | High Body Weight, Sharp Vision, Camouflage, Swimming, Parasite, Poisonous, Symbiosis protection | Nobody. The rules apply them. |
| Triggered, no choice | Communication, Cooperation, Scavenger | Nobody. They fire when their condition is met. |
| Owner chooses in own feeding turn | Carnivorous (target), Fat Tissue (convert), Grazing, Piracy (target), Hibernation | The owner. |
| Defender chooses when attacked | Running and Tail Loss (the order, and which trait for Tail Loss), Mimicry (defender picks the new target). Every usable defense must be used (open-questions.md, item 14). | The defender, in `AttackResponse`. |

A trait that needs no decision never creates a state or a prompt.

## Game progression

Progress = share of the deck used. `100 * (1 - deckCount / startDeckCount)`.
