# Open Questions

Status: **Open** or **Decided**. A decided item wins over every other source. Add the date and the answer. Items are in number order.

| # | Question | Status | Answer |
|---|---|---|---|
| 1 | High Body Weight art and text. | Decided 2026-11-23 | Art and text uploaded. +1 food. "This animal can only be attacked by a carnivorous with HIGH BODY WEIGHT." Both cards (Fat Tissue and Carnivorous bottom) are in `img/cards/en/`. |
| 2 | Copies per card, deck size. | Decided 2026-11-21 | 84 cards. See 07-cards.md. |
| 3 | Bottom traits of each card. | Decided 2026-11-21 | From the art: Fat Tissue or Carnivorous. See 07-cards.md. Burrowing: Fat Tissue (item 21). |
| 4 | License for art, names and rules on BGA. | Decided 2026-11-21 | Owner is in contact with the co-author. BGA has a license. |
| 5 | Chains: does a Cooperation blue token trigger more links? | Decided 2026-11-21 | Any food token an animal receives (red or blue) gives 1 blue token to its Cooperation partner. The exception is a blue token made from fat. If the partner has Cooperation with another animal, that animal also gets 1 blue, and so on. Loop guard (ours): in a ring of animals, each link fires once per original token. Derived, please check: Communication moves red tokens from the food bank only, so a Cooperation blue token does not trigger Communication, but a red token given by Communication does trigger Cooperation. Also to check: a FED partner can take the blue token only into empty Fat Tissue. |
| 6 | Passing in the feeding phase. | Decided 2026-11-27 | A player must act while they have a possible action. If the food bank has red tokens and the player has an unfed animal, they must take food. They may pass only when all their animals are fed and they choose not to use optional actions. Once passed, they are out of the phase. See item 34 for the edge cases. |
| 7 | Do pairwise traits score 1 VP per animal, or per card? | Decided 2026-11-21 | 1 VP per card, once. |
| 8 | Tie break "more cards in discard pile". | Decided 2026-11-21 | Compare the players' own discard piles. |
| 9 | Last turn. | Decided 2026-11-21 | The turn after the draw that empties the deck. |
| 10 | Player count. | Decided 2026-11-21 | 2-8 players. |
| 11 | Piracy: may it take from the owner's own animals? | Decided 2026-11-21 | Yes, any other animal. |
| 12 | Symbiosis: if the symbiont is eaten, does the partner lose protection? | Decided 2026-11-21 | Yes. |
| 13 | Tail Loss with only the Tail Loss card: may it discard itself? | Decided 2026-11-21 | Yes. |
| 14 | Running fails, then Mimicry or Tail Loss. Any order? | Decided 2026-11-21 | The owner picks the order. |
| 15 | Defender times out or leaves during `AttackResponse`. | Decided 2026-11-27 | No defense is used and the animal is eaten. BGA's normal clock applies. |
| 16 | Extensions: names, cards, rules. | Open | Base game first. Extensions add cards and some rules. Owner will provide each one later. How it works on BGA: see 04-extensions.md. |
| 17 | Undo of a card play before the next player acts. | Decided 2026-11-21 | No undo. |
| 18 | Is the English art final? | Open | No (2026-11-27). More changes are coming. Re-check `07-cards.md` and the trait texts when new art arrives. |
| 19 | Deck size by player count. | Decided 2026-11-21 | 2-4 players: one set (84). 5-8 players: two sets (168). Same as the rules PDF. |
| 20 | Camouflage and Grazing have a Fat Tissue bottom. | Decided 2026-11-21 | Yes. Owner has the physical cards from the co-author. |
| 21 | Burrowing: English name, text, bottom trait, food modifier. | Decided 2026-11-23 | Card uploaded. Name: Burrowing. Text: "can't be attacked by a carnivorous when it is FED." Bottom trait: Fat Tissue. Food modifier: none shown on the card, so 0. |
| 22 | Which languages first? | Decided 2026-11-27 | English only for the first release. Other languages and who translates them: later. The code stays ready (08-localization.md). |
| 23 | Does BGA allow storing an event log table or sending events to an outside service? We need to ask BGA. | Open | Until answered: `NullAnalyticsSink` plus BGA stats. |
| 24 | Language dependent games: read the live BGA page and record the gameinfos keys. | Open | |
| 25 | Front of an animal card played back side up. | Decided 2026-11-27 | The front is never shown to anyone, the owner included. It has no game effect. |
| 26 | Card orientation. | Decided 2026-11-21 | Animal = back side up. Trait = front side up, shifted so the trait is visible. From the owner. The rules PDF text lost its icons in text extraction, and I misread it. |
| 27 | Fat tokens on an animal that is not FED. | Decided 2026-11-23 | The game's author: conversion is manual. The player takes fat tokens and turns them into blue tokens instead of taking food from the food bank. Our addition, agreed with the owner: if conversion is the last thing the player can do (food bank empty, no other action) and an unfed animal has enough fat to become FED, the game converts it automatically, using only the fat needed. It is as if the animal ate its fat to survive. If the fat is not enough to make the animal FED, nothing is converted. Extinction itself never converts fat. See item 33. |
| 28 | Burrowing: if an animal is FED by Hibernation, is it protected? Does fat in Fat Tissue count as FED? | Decided 2026-11-21 | Hibernation counts as FED. Fat tokens alone do not. |
| 29 | Mimicry: forced or optional redirect? | Decided 2026-11-23 | Forced, once per turn. The card says the owner "must redirect the attack to another of their animals that the carnivorous is capable of attacking" when attacked for the first time during a turn. The game's author confirmed: it works only once per turn, the redirect is forced, and if no other animal can be attacked, the attack stays on this animal. |
| 30 | Grazing: how many red tokens can one player destroy in one feeding turn? | Decided 2026-11-21 | Owner: the player can use every Grazing trait on their animals. Two animals with Grazing means up to two red tokens destroyed. Each Grazing trait destroys one token per use. Still to confirm: is "up to two" per feeding turn (one action), or can each Grazing be used once per round? Default: once per feeding turn of its owner. |
| 31 | Offline play on mobile. | Decided 2026-11-27 | No. Online only. One copy of the rules, in PHP. |
| 32 | Mimicry details. | Decided 2026-11-23 | (a) The redirect target may have its own Mimicry. A and B both have Mimicry: the attack on A goes to B, B may send it back to A, and A's Mimicry is already used, so A is attacked. No loop. (b) Mimicry is applied first, if it is unused this turn. Then Running and Tail Loss in the owner's order. (c) Mimicry is used up only when it redirects an attack. An attack stopped by Running does not matter, because Mimicry has already been applied before Running. If there is no legal redirect target, the attack stays and Mimicry is not used up. Order is kept in the defense configuration (05-architecture.md). |
| 33 | When does automatic fat conversion run? | Decided 2026-11-27 | At that player's last possible action, as the owner first said. |
| 34 | Forced feeding, edge cases. | Decided 2026-11-27 | (a) Only an unfed animal forces the take. Filling an empty Fat Tissue of a FED animal is optional. (b) A player with no possible action is passed by the game, no click (our default). (c) With only optional actions left (Grazing, Piracy, Hibernation, attack), the player may pass. (d) Attack is optional. |
| 35 | Feeding turn structure: which traits end the turn? | Decided 2026-11-27 | Closing actions (end the turn): take a red token, attack with Carnivorous, convert fat. Free actions (the turn goes on): Grazing, Piracy, Hibernation. Piracy comes from the author's rules text (Russian, translated): it can be used at the same time as taking a red token from the food bank, or at the same time as using a Carnivorous trait of the player's animal. So a turn with Piracy must close with take food or attack, never with fat conversion. If after Piracy no take-food or attack is possible, the turn ends by itself. A player must still take food if they have an unfed animal that can take it, so Grazing cannot replace taking food then. |
| 36 | Food receiving edge cases. | Decided 2026-11-27 | (a) A token that goes into Fat Tissue counts as received, so Cooperation fires. (b) A token nobody can take (animal FED, no free fat) is lost. (c) Symbiosis blocks every source of food, checked at the moment the token arrives. Example: two animals share Cooperation and Symbiosis. The symbiont gets a token and is now FED. Right after, Cooperation or Communication gives the protected animal its token automatically. If the symbiont is still not FED, the token to the protected animal is lost. (d) Piracy: the game takes the victim's token, red first (then blue). The pirate always gets 1 blue. |
| 37 | End of game details. | Decided 2026-11-27 | (a) Parasite points go to the owner of the animal that carries it. (b) No draw phase after the extinction phase of the last turn. (c) Cards of dead or eaten animals go to the discard pile of the animal's owner (from the rules PDF). |
| 38 | Development: may a player with no animals pass without playing a card? | Decided 2026-11-27 | No. Owner decision: a player with no animals and at least one card in hand must play a card before passing. Once they have an animal they may pass. This differs from the printed rules, which allow passing at any time (the first-turn PDF shows Alex passing to save a card, but Alex had animals). Not yet confirmed with the game's author. |
| 39 | Scavenger: the first Scavenger in order is already FED. Where does the blue token go? | Decided 2026-11-27 | Owner: it skips to the next Scavenger in order (attacker's owner first, then clockwise) that is not FED. If none can eat, the token is lost. |
| 40 | May a player with a hungry Carnivorous attack instead of a forced food take? | Decided 2026-11-27 | Owner: yes. Attacking counts as the forced action (card: "instead of taking a token, attack"). The player still may not pass while food can be taken. |

## How to close an item

1. Write the answer in the table.
2. Change the status to **Decided** with the date.
3. Update the matching spec file in the same commit.
