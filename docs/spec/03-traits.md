# 03 - Traits

Source: card images in `img/cards/en/` and the rules PDF in `docs/rules/`. Text is paraphrased. Where the card is silent, see `open-questions.md`.

Legend: **Kind** is how the trait works.

- Passive: always on.
- Defense: reacts when the animal is attacked.
- Feeding action: used on your own feeding turn.
- Pairwise: sits on two animals.
- Reaction: reacts to an event.

## Card faces

A card has a top trait and may have a bottom trait. Bottom traits on the cards: Fat Tissue, Carnivorous (+1). The full list of cards is in 07-cards.md.
The player picks one trait (top or bottom) when playing the card as a trait. The card is placed front side up with the chosen trait showing. Played as an animal, the card goes back side up, and its front (traits) is not used. The card back is `card_back.png`.

UI note: the animal shows the card back. Trait cards are drawn above the animal, the newest on top, each shifted so only the strip with the chosen trait shows (owner decision 2026-11-27; on the real table they are tucked under it).

- Top trait chosen: the card stays as it is. The top of the card shows.
- Bottom trait chosen: the card is rotated 180 degrees. The bottom trait is printed upside down on the card, so the rotation puts it at the top, readable, and it is the part that shows.
- The client does this with a CSS rotation of the same picture. No extra image files.
- The server stores which face was chosen: `face` = `top` or `bottom`.

## Catalog

| Trait | Kind | Food mod | Effect |
|---|---|---|---|
| Carnivorous | Feeding action | +1 | In your feeding turn, instead of taking a token, attack an animal. Eaten: attacker gets 2 blue. Once per animal per turn. One per player per feeding round. Can attack own animals. Cannot attack if FED with no empty Fat Tissue. |
| Fat Tissue | Feeding action | 0 | When this animal is FED and would get a token, the token becomes a yellow fat token on this card. Max 1 fat token per Fat Tissue card. Many allowed per animal. In your feeding turn, instead of taking a red token, turn any number of fat tokens of one animal into blue tokens. Not counted as "getting food". Automatic case: if the player has no other possible action and an unfed animal has enough fat to become FED, the game converts only the fat needed (open-questions.md, item 27). |
| High Body Weight | Passive | +1 | This animal can only be attacked by a Carnivorous with High Body Weight. |
| Burrowing | Passive | 0 | This animal can't be attacked by a Carnivorous when it is FED. Russian name "Норное". Bottom trait on the card: Fat Tissue. |
| Sharp Vision | Passive | 0 | A Carnivorous with this trait can attack an animal with Camouflage. |
| Camouflage | Passive | 0 | Can only be attacked by a Carnivorous with Sharp Vision. |
| Swimming | Passive | 0 | Can only be attacked by a Carnivorous with Swimming. A Carnivorous with Swimming can only attack an animal with Swimming. |
| Running | Defense | 0 | When attacked by a Carnivorous, roll 1 die. On 4, 5, 6 the animal survives. The attacker cannot attack another animal this turn. |
| Mimicry | Defense | 0 | When this animal is attacked by a Carnivorous and its Mimicry is not yet used this turn, the owner must redirect the attack to another of their animals that the Carnivorous is able to attack. The owner picks which one. Redirecting uses Mimicry up for the turn. If there is no such animal, the attack stays on this animal and Mimicry is not used up. Mimicry is applied before Running and Tail Loss. The redirect target may have its own Mimicry and redirect the attack back, but each Mimicry works only once per turn, so it cannot loop. Later attacks on it in the same turn are not redirected. Confirmed by the game's author (2026-11-23). See open-questions.md, items 29 and 32. |
| Tail Loss | Defense | 0 | When attacked by a Carnivorous, discard this card (it may discard itself) or another trait card of this animal. The animal survives. The attacker gets only 1 blue. |
| Poisonous | Reaction | 0 | The Carnivorous that ate this animal dies in the extinction phase of this turn. |
| Grazing | Feeding action | 0 | Optional. In each of your feeding turns, the owner may use every Grazing trait on their animals. Each use destroys 1 red token from the food bank. Two animals with Grazing: up to 2 tokens. Does not end the turn. Used together with taking a token. Needs a token in the bank. It may take the last one, even when the player would have to take food, so the player's own animals may starve (open-questions.md, item 51). Not offered when every other player has passed and all the player's animals are FED: it would change nothing (item 53). The owner decides whether to use it. All red tokens are the same, so there is no target to pick. See open-questions.md, item 30. |
| Piracy | Feeding action | 0 | Once per turn, in your feeding turn: take 1 token from any other animal that got a token this turn and is not FED, including the owner's own other animals. The game takes a red token first, then a blue. The pirate gets 1 blue, so it must be able to take a token: not FED, or FED with an empty Fat Tissue (item 52). Used together with taking a red token or with an attack. Does not end the turn (open-questions.md, items 35, 36). |
| Scavenger | Reaction | 0 | When any other animal is eaten, this animal gets 1 blue. Only one scavenger on the table gets it, starting with the animals of the attacker's owner, then clockwise. A scavenger that cannot take a token is skipped. A FED scavenger with an empty Fat Tissue takes it as fat. Swimming does not matter (open-questions.md, items 39, 43, 44). Cannot be on a Carnivorous animal. |
| Hibernation Ability | Feeding action | 0 | Use in your feeding turn. The animal counts as FED. Does not end the turn. Not two turns in a row. Not in the last turn of the game. |
| Parasite | Passive | +2 | Played only on an opponent's animal. Extra +2 VP at the end. |
| Communication | Pairwise | 0 | When one animal of the pair gets a red token from the food bank, the other immediately gets a red token from the bank, out of turn order. If the other cannot take it (FED with no free fat, or blocked by Symbiosis), the token stays in the bank. If more Communication links could fire than the bank has tokens, the owner's picks decide who gets them (open-questions.md, item 48). |
| Cooperation | Pairwise | 0 | When one animal of the pair gets a red or blue token, the other immediately gets 1 blue. Blue tokens made from fat do not trigger it. It chains: if the partner has Cooperation with another animal, that animal also gets 1 blue. Each link fires once per chain, so an animal linked twice may get 2 tokens (author, open-questions.md, item 49). A link carries only 1 blue token, even when its animal got 2 (an eaten animal, or two links) (author, 2026-12-28, item 49). |
| Symbiosis | Pairwise | 0 | One animal is the symbiont (marked by the arrow on the card). The other cannot be attacked while the symbiont lives. If the symbiont is eaten or dies, the protection ends. The other gets red or blue tokens only after the symbiont is FED. |

## Attack pipeline

An attack passes through these steps in order. Each step is its own rule class (see 05-architecture.md).

1. **Attacker check**: the attacker has Carnivorous, has not used it this turn, and is not FED with full fat. An attack uses the Carnivorous trait for the turn, whatever the result: eaten, escaped by Running, or Tail Loss. So each Carnivorous gets one attack per turn. The Running card text ("cannot attack another animal this turn") is then already covered. We still keep it as its own rule, in case an extension gives extra attacks.
2. **Target check** (every check must allow):
   - Camouflage: attacker needs Sharp Vision.
   - Swimming: attacker and target must both have it, or neither.
   - High Body Weight: attacker needs it.
   - Burrowing: the target cannot be attacked while it is FED. Hibernation makes an animal FED, so it counts. Mimicry cannot redirect to such an animal.
   - Symbiosis: target is not the protected animal while its symbiont lives. The link goes away when the symbiont dies, so a link on the table means the symbiont lives. Mimicry cannot redirect to a protected animal.
3. **Defense** (every usable defense must be used. Mimicry runs first. The owner then picks the order of the others. See 05-architecture.md, Defense order):
   - Running: roll. If 4-6, stop. The attack failed.
   - Mimicry: only on the first attack on this animal this turn. The owner must redirect to another own animal that passes step 2. If there is none, nothing happens. Go to step 2 with the new target.
   - Tail Loss: discard a trait. Attack ends. Attacker gets 1 blue.
4. **Eat**: the target dies. Attacker gets 2 blue. Traits and links go to discard.
5. **Reactions**: Poisonous marks the attacker. Scavenger gives 1 blue to one scavenger.

If a defense fails (Running roll 1-3), the next usable defense must be used. There is no "use no defense" (open-questions.md, item 14).

## Timing details

- "Used" traits (Carnivorous, Piracy, Hibernation) are turned sideways on the table to show they were used this turn (the rules PDF). In the game this is a `used` flag. The client draws the card turned. The flag is reset in the draw phase, which turns the card back.
- Hibernation also needs to remember the last turn it was used, because it cannot be used two turns in a row. Keep `last_used_turn` for it. The card stays turned in the next turn too (owner, 2026-12-16), as a sign that it cannot be used. This is only a display flag, `resting` (`AttachedTrait::isResting`, true when `last_used_turn` is the turn before). It is separate from `used`, because `used` makes the animal FED. `turn_started` carries `resting_card_ids`.
- Fat tokens stay on the card between turns. All other food tokens are removed in the draw phase.
- Pairwise traits die with either animal.
- Communication and Cooperation take effect during any player's feeding action.
- Cooperation chains across animals. Each link fires at most once per chain, so a ring has no endless loop (author, open-questions.md, items 5, 49). A token may come back to the first animal.
- Communication moves red tokens from the food bank only. A red token it gives counts as food and triggers Cooperation. A Cooperation blue token does not trigger Communication.
- Order (open-questions.md, item 48): the rules say "you decide in which order to use your pairwise traits". An animal that got a token in this chain "has food". Every unused link from an animal with food to a partner that can take the token is a move. One move fires by itself. With two or more, the owner picks one move, then the moves are listed again, until none is left. A link with food on both ends may go either way: the owner picks the direction. Example: Communication and Cooperation on one pair, 2 red tokens in the bank. Communication first takes the last red token; Cooperation first feeds the partner with a blue token and leaves the red token in the bank. A player who left takes the first move (Communication first).
- A link fires only when its partner can take the token now. A link that could not fire may still fire later in the same chain (for example after a symbiont becomes FED).
- Every source of food goes through the same chain: taking a red token, an attack reward, a Tail Loss reward, a Scavenger token. Fat use is not food and fires nothing.
- A pairwise link carries 1 token, whatever its animal got in this chain (author, 2026-12-28, item 49). An eaten animal's 2 tokens go to the eater; each Cooperation link gives 1 blue to its partner. Communication always gives 1 red.
- The owner of the animals picks, even on another player's turn (an attack reward, a Scavenger). After an eaten animal the attacker's chain runs first, then the Scavenger's (item 58).
- A token the first animal cannot take is lost, and no link fires (item 36).

Engine choices with no effect on play (moved from code comments in refactor R2, no rules source):

- A token goes into the first empty Fat Tissue. Fat use empties the last filled Fat Tissue first.
- Mimicry gives a new target. Its defenses start fresh, because it is another animal.

## Trait data format (for code)

Each trait has one record. Extensions add more records.

```
id:            string, stable, never reused (e.g. "carnivorous")
foodModifier:  int   (also the extra VP at the end; see 01-overview.md)
placement:     OWN_ANIMAL | OPPONENT_ANIMAL | OWN_PAIR
unique:        bool (false for Fat Tissue)
```

Behaviors are separate classes. See 05-architecture.md.
