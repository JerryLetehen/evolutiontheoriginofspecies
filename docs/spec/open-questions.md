# Open Questions

Status: **Open** or **Decided**. A decided item wins over every other source. Add the date and the answer. Items are in number order.

| # | Question | Status | Answer |
|---|---|---|---|
| 1 | High Body Weight art and text. | Open | Owner will provide later (2026-11-21). Art missing for both High Body Weight cards. Effect taken from the rules PDF meanwhile. |
| 2 | Copies per card, deck size. | Decided 2026-11-21 | 84 cards. See 07-cards.md. |
| 3 | Bottom traits of each card. | Decided 2026-11-21 | From the art: Fat Tissue or Carnivorous. See 07-cards.md. Burrowing bottom is unknown (item 21). |
| 4 | License for art, names and rules on BGA. | Decided 2026-11-21 | Owner is in contact with the co-author. BGA has a license. |
| 5 | Chains: does a Cooperation blue token trigger more links? | Decided 2026-11-21 | Any food token an animal receives (red or blue) gives 1 blue token to its Cooperation partner. The exception is a blue token made from fat. If the partner has Cooperation with another animal, that animal also gets 1 blue, and so on. Loop guard (ours): in a ring of animals, each link fires once per original token. Derived, please check: Communication moves red tokens from the food bank only, so a Cooperation blue token does not trigger Communication, but a red token given by Communication does trigger Cooperation. Also to check: a FED partner can take the blue token only into empty Fat Tissue. |
| 6 | Can a player act again in feeding after passing? | Open | Source: the rules PDF says each phase has rounds and "the player who can't or doesn't want to act passes". It says a pass is final only for development. For feeding it only says the phase ends when the bank is empty and players have used the traits they wanted. Default: pass is final per phase. |
| 7 | Do pairwise traits score 1 VP per animal, or per card? | Decided 2026-11-21 | 1 VP per card, once. |
| 8 | Tie break "more cards in discard pile". | Decided 2026-11-21 | Compare the players' own discard piles. |
| 9 | Last turn. | Decided 2026-11-21 | The turn after the draw that empties the deck. |
| 10 | Player count. | Decided 2026-11-21 | 2-8 players. |
| 11 | Piracy: may it take from the owner's own animals? | Decided 2026-11-21 | Yes, any other animal. |
| 12 | Symbiosis: if the symbiont is eaten, does the partner lose protection? | Decided 2026-11-21 | Yes. |
| 13 | Tail Loss with only the Tail Loss card: may it discard itself? | Decided 2026-11-21 | Yes. |
| 14 | Running fails, then Mimicry or Tail Loss. Any order? | Decided 2026-11-21 | The owner picks the order. |
| 15 | Time limit for the defender in `AttackResponse`. | Open | Reworded. BGA has one clock for all players and every move. We cannot set a special time for the defender. What we must decide is what happens when the defender runs out of time or leaves (zombie). Default: no defense is used and the animal is eaten. |
| 16 | Extensions: names, cards, rules. | Open | Base game first. Extensions add cards and some rules. Owner will provide each one later. How it works on BGA: see 04-extensions.md. |
| 17 | Undo of a card play before the next player acts. | Decided 2026-11-21 | No undo. |
| 18 | Some PDF cards show Russian text. Is the English art final? | Open | |
| 19 | Deck size by player count. | Decided 2026-11-21 | 2-4 players: one set (84). 5-8 players: two sets (168). Same as the rules PDF. |
| 20 | Camouflage and Grazing have a Fat Tissue bottom. | Decided 2026-11-21 | Yes. Owner has the physical cards from the co-author. |
| 21 | Burrowing ("Норное"): confirm the English name, exact card text, the bottom trait, and the food modifier. | Open | Effect given by owner 2026-11-21: when FED, cannot be attacked. Still needed: English name and wording, bottom trait, food modifier (default 0), and the art. |
| 22 | Which languages first? Who translates strings and card faces? | Open | |
| 23 | Does BGA allow storing an event log table or sending events to an outside service? We need to ask BGA. | Open | Until answered: `NullAnalyticsSink` plus BGA stats. |
| 24 | Language dependent games: read the live BGA page and record the gameinfos keys. | Open | |
| 25 | Animal card played back side up: may its owner look at the hidden front? Does the front matter at all (for example in the discard pile or in analytics)? | Open | Default: no game effect. Store the card id for the owner only. |
| 26 | Card orientation. | Decided 2026-11-21 | Animal = back side up. Trait = front side up, shifted so the trait is visible. From the owner. The rules PDF text lost its icons in text extraction, and I misread it. |
| 27 | An animal has fat tokens but is not FED when the feeding phase ends. Does extinction convert fat to food automatically? | Open | Default: no. The PDF allows conversion only in the owner's feeding turn, and it is optional. The feeding phase ends when the bank is empty and every player has used the traits they wanted to use. A player who passes with an unfed animal that has fat loses it. Proposal to discuss: a warning before pass, no forced conversion. House rule seen at the owner's table: fat counts as food automatically at extinction (use only the fat needed). Owner will ask the game's author (2026-11-21). Until the answer, keep the printed rule. If the author agrees, build it as a table option. |
| 28 | Burrowing: if an animal is FED by Hibernation, is it protected? Does fat in Fat Tissue count as FED? | Decided 2026-11-21 | Hibernation counts as FED. Fat tokens alone do not. |
| 29 | Mimicry: is the redirect optional or forced? The English card says "you can choose another animal". The owner's paper rules say the owner "should" redirect when a legal animal exists. | Open | Card text: optional. Paper rules: forced. Waiting for the owner's choice. If forced, the defender picks the new target but cannot skip. |
| 30 | Grazing: how many red tokens can one player destroy in one feeding turn? | Decided 2026-11-21 | Owner: the player can use every Grazing trait on their animals. Two animals with Grazing means up to two red tokens destroyed. Each Grazing trait destroys one token per use. Still to confirm: is "up to two" per feeding turn (one action), or can each Grazing be used once per round? Default: once per feeding turn of its owner. |
| 31 | Do we need offline play on mobile? That needs a second copy of the rules in TypeScript. | Open | Default: no. Web and mobile talk to a PHP server. See 05-architecture.md, Portability. |

## How to close an item

1. Write the answer in the table.
2. Change the status to **Decided** with the date.
3. Update the matching spec file in the same commit.
