# 12 - Implementation Plan (vertical slices)

Idea (owner, 2026-11-27): build the game in small steps. Each step is a playable game on BGA Studio. Start with almost nothing, then add one trait at a time and test it.

This replaces the build order in 10-design-and-pseudocode.md, section 10. The design in 10 does not change. We build it in slices.

## Why slices

- Every slice goes through the whole stack: domain, use cases, BGA states, database, client, notifications. Wiring problems show up in the first slice, not at the end.
- We can play each slice in Studio with 2 players and with 8.
- A bug in a trait is easy to find. Only that trait changed.
- The risks in 10 (state wiring, interrupt state, Deck component) get tested early.

## How we gate content

Two switches, both in data, not in rule code:

1. **Enabled traits.** The base game lists every trait. A slice turns on a few. A card face with a trait that is not enabled cannot be played. The server rejects it and the client hides the button. Cards that have at least one enabled face go into the deck.
2. **Dev filler card.** While some cards are missing, the deck is filled to the real size (84 or 168) with a `blank` card that has no traits. A blank card can only be played as an animal.

Guards:

- `blank` exists only in dev builds. A test fails if a release build has a `blank` card in the deck, or if the deck size is not 84 or 168.
- The list of enabled traits is one constant in `BaseGame`. The last slice sets it to all traits and removes the filler.

## Rules for every slice (definition of done)

1. The spec (02, 03, 10) says what the slice does. Update it first if not.
2. Scenario tests for each rule sentence of the new trait (06-testing.md). Domain tests run without BGA.
3. Every state change publishes a `DomainEvent`. Stats update if the slice touches one.
4. All new text uses `clienttranslate()` / `_()`.
5. Works on a phone-size window (11-frontend.md).
6. Played in Studio: 2 players, and 8 players for slices that change the loop.
7. Zombie player (leaves or times out) does not stall the game.
8. Committed and tagged (`slice-0`, `slice-1`, ...).

## Slices

### Slice 0: Walking skeleton

Status: **done 2026-11-27.** All 10 Studio checks passed (owner), 20 PHPUnit tests pass.

Goal: prove the plumbing, with no game rules.

- Project builds. TypeScript and SCSS build to `modules/js/Game.js` and the CSS file. Config files load in Studio (`Reload game informations` shows no errors).
- State classes exist as stubs. A new table starts and reaches a screen with an empty board.
- `Game.php` wiring: `Container`, `BoardRepository`, `CardZones`, `EventBus` with the notification subscriber.
- `getAllDatas()` returns an empty snapshot. Client builds `BoardView` from it.
- Debug function that loads a test board (Studio only).

Proves: how services reach state classes, the Deck component with string card ids, notifications, active player change.

What slice 0 contains in code (as built):

- A full, stubbed state machine: `NewTurn`, `NextDevelopmentPlayer`, `Development`, `RollFoodBank`, `NextFeedingPlayer`, `Feeding`, `AttackResponse`, `Extinction`, `DrawCards`, `EndScore`. The only move is pass. The game ends after 2 turns so a whole game can be played to the end screen.
- Real turn logic in the domain: `Board` (turn order, pass flags, cursor), `FoodBankRule` (dice by player count), `DeckSize` (84 or 168). The rest is wiring: use cases in `Application/Turn`, `Services` as the composition root, a notification subscriber, board stored in BGA globals.
- A deck of `blank` cards, dealt 6 per player. Hand and deck counts show in the client.
- Client: TypeScript build, a view model with an event reducer (`core/BoardView.ts`), a status panel, one class per state.
- Studio debug functions: `debug_goToState`, `debug_enterAttackResponse`, `debug_checkLongCardId`.

Studio acceptance checklist (what the owner runs after uploading):

1. Upload the PHP files, `modules/js/Game.js` and `evolutiontheoriginofspecies.css`. Click Reload on game informations, game options, statistics. None shows an error.
2. Start a 2-player table. The board shows turn 1, the food bank at 0, 6 cards in hand.
3. Both players pass in development. A notification says the food bank has N tokens (1 die + 2 = 3 to 8).
4. Both pass in feeding. Turn 2 starts and the first player is the other player.
5. Both pass through turn 2. The game ends and shows scores.
6. Debug: `debug_checkLongCardId` says the long card id is OK.
7. Debug: `debug_enterAttackResponse` with the other player's id. That player gets the "Use no defense" button. After clicking, the feeding phase goes on.
8. Start an 8-player table. The deck count is 168 minus 48 = 120 at the start.
9. Reload the page (F5) in the middle of a phase. The board and the pass list come back right.
10. Browser console: no errors.

### Slice 1: Animals and food

Status: **done 2026-11-27.** Studio checklist passed (owner). The 6-card draw check moved to slice 3. 51 PHPUnit tests pass on PHP 8.4. Added during the slice: a player with no animals must play a card before passing (open-questions.md, item 38).

The whole deck is `blank` cards. The only moves are: play a card as an animal, take a red token, pass.

- Setup: deck of 84 (2-4 players) or 168 (5-8), 6 cards each, BGA first player.
- Development phase: play animal or pass. A player with no cards passes.
- Food bank: dice by player count (data table from 02-game-loop.md).
- Feeding phase: take a red token for an unfed animal. Forced take. Pass only when allowed. Auto-pass when no action.
- Extinction: unfed animals die, cards go to the owner's discard pile.
- Draw: `1 + animals`, or 6 if no animals and no hand. Last-turn flag when the deck is empty.
- End: score is 2 per surviving animal. Tie break by discard pile size.
- Client: hand, own area, opponents, food bank, tokens on animals, buttons from `getArgs()`.
- Stats: `animals_played`, `food_taken`, `turns_played`.

Exit: a full game plays from start to final score, with 2 and with 8 players.

What slice 1 contains in code (as built):

- Domain: `Animal` (food need 1, red and blue both feed), `Board` holds animals and the last-turn flag. Rules: `FeedingOptions`, `ExtinctionRule`, `DrawRule`, `Scoring`. Ports: `CardZones` (deck, hands, discards), `ScoreBoard`. `RuleViolation` carries a reason code, never text.
- Use cases: `PlayAnimal`, `TakeFood` (forced take, pass check), `NextActor` (auto-pass with no possible move), `RunExtinction`, `DealCards` (one card at a time, clears food, sets the last turn), `FinalScore` (tie breaker = discard pile).
- BGA: `BgaCardZones` (Deck component), `BgaBoardRepository` reads and writes the `animal` table, `StatsSubscriber`, `UserMessages` (translated errors). The slice 0 two-turn stop is gone. The game ends after the last turn.
- Client: `TableView` (info bar, player rows, hand), click a card then "Play as animal", tap a highlighted animal to feed it. Red tokens are round, blue are square.
- Tests: 48 PHPUnit tests, including whole games for 2, 4, 5 and 8 players. Run `tools/test` (PHP 8.4).
- Debug: `debug_drainDeck(keep)` leaves only a few cards in the deck, to reach the last turn fast.

Studio acceptance checklist (slice 1):

1. Upload `modules/`, `evolutiontheoriginofspecies.css`. Start a new 2-player table (the database changed, so old tables do not count).
2. Development: click a card, then "Play as animal". The animal appears in your row, your hand count drops by one, the other player sees it.
3. "Pass" asks for confirmation if you still have cards. After both pass, the food bank is rolled.
4. Feeding: your hungry animals are highlighted. Tap one: it gets a red token and a green ring. Players take turns, one token each.
5. A player whose animals are all fed is passed by the game ("has no possible move and passes").
6. Extinction: animals with no food die and the owner's discard count goes up.
7. Draw: each player gets 1 + animals cards. Food tokens are gone at the start of the next turn. (The "6 cards with no animals and no hand" case is hard to reach without attacks. It is covered by unit tests and moved to the slice 3 checklist.)
8. Debug `debug_drainDeck` with keep 4, then play on. The log says the deck is empty and the next turn is the last one. After that turn the game ends with 2 points per animal. The tie breaker shows the discard pile.
9. Reload (F5) during development and feeding: animals, tokens, hand and counts come back right.
10. Phone-size window: rows scroll sideways, cards and animals are easy to tap.
11. 8-player table: setup works, the deck count starts at 120.
12. Browser console: no errors.

### Slice 2: Fat Tissue

Note: built after slice 3 (owner's choice).

Cards: faces with Fat Tissue (bottom side of several cards). Other faces stay disabled.

- Play a card as a Fat Tissue trait (first test of the top/bottom face and the 180 degree turn).
- Fat storage in a FED animal. Manual fat conversion (closing action). Automatic conversion at the player's last action.
- `FoodService` with the fat rules. `NextFeedingPlayer` auto logic gets real use.

Status: **done 2026-11-27.** All 10 Studio checks passed (owner). 98 PHPUnit tests pass on PHP 8.4. Fixed during the slice: new animal placement after a death (rows now close gaps), log lines for tokens stored as fat. Built after slice 3, so trait play already existed.

What slice 2 contains in code (as built):

- Fat Tissue switched on (7 card designs have it on the bottom, 28 more real cards per set).
- `Animal::receive()`: food while not FED, else fat into the first empty Fat Tissue, else lost. Used by taking food, eating and Scavenger. `useFat()` turns fat into blue tokens.
- Feeding options: take food is also offered for a FED animal with an empty Fat Tissue (optional, items 34 and 36). `UseFat` is a closing action (at most what the animal needs). A FED Carnivorous with an empty Fat Tissue may attack; the reward goes to fat.
- Leaving feeding (Pass or passed by the game) lets every hungry animal with enough fat eat just what it needs (`LeaveFeeding`, `FatRule`; items 27 and 33). Using fat alone does not keep a player in the phase.
- Scavenger: a FED Scavenger with an empty Fat Tissue takes the token as fat (item 43, to confirm with the author).
- Client: yellow diamond fat token on the Fat Tissue strip. Tapping an animal with several moves shows buttons: Take food / Store as fat, Attack, Use N fat.
- Tests: 96 PHPUnit tests.

Studio acceptance checklist (slice 2):

1. Upload `modules/`, `evolutiontheoriginofspecies.css`. Start a new 2-player table.
2. Play a card's bottom face as Fat Tissue (for example Camouflage / Fat Tissue): the strip is turned and reads Fat Tissue. A second Fat Tissue on the same animal is allowed.
3. Feed that animal until it is FED. While the bank has food, it is still highlighted. Tap it: "Store as fat" (since 2026-12-06 a tap only shows the button). A yellow diamond appears on the strip. Pass is offered now (fat is optional).
4. Next turn: the fat is still there, the food tokens are gone.
5. Make the animal hungry with fat while the bank has food: tap it, buttons "Take food" and "Use 1 fat". Use fat: the diamond goes, a blue token appears, the bank keeps its tokens.
6. Empty bank, hungry animal with enough fat: when you pass (or the game passes you), the log says the animal eats its fat and it survives extinction.
7. Hungry animal with not enough fat (for example a Carnivorous with 1 fat): it keeps its fat and dies.
8. A FED Carnivorous with an empty Fat Tissue is offered Attack. After eating, the reward shows as fat.
9. A FED Scavenger with an empty Fat Tissue gets the Scavenger token as fat.
10. F5 keeps all fat tokens. Phone size: diamonds visible. Console: no errors.

### Slice 3: Carnivorous and eating

- Carnivorous (+1 food need). Attack as a closing action. Eat: 2 blue tokens. Dead animal's cards to discard.
- Attacker rules, target not self. No defenses yet, so no `AttackResponse` state.
- Poisonous (mark at eat, dies at extinction) and Scavenger (blue token to one scavenger, placement rule).
- Stats: `animals_eaten`, `animals_lost`.
- Studio check moved here from slice 1: a player who loses every animal and has no cards in hand draws 6 cards in the draw phase.

Status: **done 2026-11-27.** All 12 Studio checks passed (owner), including the 6-card draw moved from slice 1. 82 PHPUnit tests pass on PHP 8.4. Added during the slice: traits drawn above the animal, a new animal can go at any place in the row, trait name text hidden for now. Slice 2 was skipped, so slice 3 also brings what slice 2 would have started: playing a card as a trait, the face choice and the 180 degree turn.

What slice 3 contains in code (as built):

- Card data: `Domain/Card/BaseGame` (all 20 designs, 84 cards, all 19 traits), `CardCatalog` (enabled traits: Carnivorous, Poisonous, Scavenger), `DeckBuilder` (cards with an enabled face, blank filler to 84 or 168).
- Traits on animals: `AttachedTrait`, food need = 1 + modifiers, `PlacementRule` (own animal, no duplicates, Scavenger and Carnivorous exclude each other), `PlayTrait` use case.
- Attacks: `AttackRule` (unused Carnivorous, attacker not FED, any other animal), `Predation` (2 blue tokens, extra token lost when FED, Poisonous mark, first hungry Scavenger in order gets 1 blue), `Attack` use case. Attack may replace the forced take (item 40). Carnivorous is reset in the draw phase.
- Extinction also kills poisoned animals. Animal and trait cards go to the owner's discard pile.
- Scoring: 2 per animal, 1 + food modifier per trait.
- Client: real card art in the hand, trait strips under animals (bottom face turned 180 degrees), tap any trait or card to zoom, Play as animal / Play <trait> then tap the animal, feeding with Take food / Attack then tap the target.
- Debug: `debug_giveCard(cardType, playerId)`.
- Tests: 78 PHPUnit tests, full games now play with the real deck, traits and attacks.

Studio acceptance checklist (slice 3):

1. Upload `modules/`, `evolutiontheoriginofspecies.css`. Start a new 2-player table.
2. The hand shows card pictures for real cards and the dashed blank card for filler. Tap a card when it is not your turn: it opens big. Tap again to close.
3. Development: tap a Carnivorous card (for example Poisonous / Carnivorous). Buttons: Play as animal, Play Poisonous, Play Carnivorous. Choose Play Carnivorous, then tap your animal. The trait strip appears under the animal, the card is turned (the Carnivorous name reads the right way up), the food label shows 0/2.
4. Try to put a second Carnivorous on the same animal, and a Scavenger on a Carnivorous: the buttons do not offer those animals.
5. Feeding: a hungry Carnivorous has a red outer ring. Tap it: Take food / Attack. Attack, then tap an enemy animal. The enemy animal and its traits leave, the enemy discard count goes up by 1 + traits, the attacker gets 2 blue (square) tokens and its Carnivorous strip shows used.
6. Attack a Poisonous animal: the attacker shows a skull. It dies in the extinction phase even though it is fed (log: dies of poison).
7. Scavenger: with a hungry Scavenger on the table, an eaten animal gives it 1 blue token. A fed Scavenger is skipped for the next one.
8. Pass is offered only when no food can be taken. With only an attack left it asks "Pass without attacking?".
9. Moved from slice 1: a player who loses every animal and has no cards draws 6. Use `debug_giveCard` to set it up if needed.
10. End: points are 2 per animal + 1 per trait + 1 for each Carnivorous.
11. F5 during development and feeding: traits, used marks, skulls and tokens come back right.
12. Phone size: trait strips readable, tap to zoom works. Browser console: no errors.

### Slice 4: Target rules

Pure yes/no rules, no new player choices:

- Sharp Vision and Camouflage.
- Swimming.
- High Body Weight (+1 food need and a target rule).
- Burrowing (needs `isFed`, so Hibernation FED later also counts).

Each gets scenario tests with every combination.

Status: **done 2026-11-27.** Studio checks passed (owner), except two skipped by the owner: Burrowing in Studio (check 5) and the no-target attacker (check 6). Both are covered by unit tests (`TargetRulesTest`). Added during the slice: BGA player panels (hand, discard, first player, gray when passed) and the live score.

What slice 4 contains in code (as built):

- Traits switched on: Sharp Vision, Camouflage, Swimming, High Body Weight, Burrowing. Swimming adds 8 cards per set, the others turn on top faces of cards already in the deck.
- `Domain/Rules/Target/`: one `TargetRule` class per trait (`CamouflageTarget`, `SwimmingTarget`, `HighBodyWeightTarget`, `BurrowingTarget`), listed in `BaseGame::targetRules()`. `AttackRule` asks every rule. Sharp Vision has no class: Camouflage reads it.
- High Body Weight: +1 food need and +1 point come from its data (food modifier).
- No client change: the server sends only legal attack targets, so protected animals are never highlighted.
- Tests: 115 PHPUnit tests (13 target combinations, fed and fat cases for Burrowing).

Studio acceptance checklist (slice 4):

1. Upload `modules/`. Start a new 2-player table. (Use `debug_giveCard` to get the cards you need, for example `camouflage__fat_tissue`, `sharp_vision__fat_tissue`, `swimming`, `high_body_weight__carnivorous`, `burrowing__fat_tissue`.)
2. Camouflage: a plain Carnivorous cannot pick it as a target. With Sharp Vision on the Carnivorous it can.
3. Swimming: a land Carnivorous cannot attack a swimmer, a swimming Carnivorous can. A swimming Carnivorous cannot attack a land animal.
4. High Body Weight: the animal needs one more food (label x/2). Only a Carnivorous with High Body Weight can attack it. A Carnivorous with High Body Weight needs 3 food.
5. Burrowing: hungry, it can be attacked. Once FED it cannot. Fat alone does not protect it.
6. A Carnivorous whose only targets are protected gets no Attack button (and the game may pass the player).
7. Final points: High Body Weight gives 1 + 1 extra.
8. F5, phone, console: no problems.

### Slice 5: Defenses and the interrupt state

- `AttackResponse` state and `PendingAttack` saved in a global.
- Running (dice and choice to use it).
- Tail Loss (choice of the trait to discard).
- Mimicry (forced redirect, defender picks the target, once per turn).
- `DefenseOrder` configuration and the "every defense listed once" test.
- Zombie defender: uses every defense in order, first legal choice.

This is the hardest slice. Prototype `AttackResponse` early in Studio (even with one fake defense) while doing slice 3.

Status: **done 2026-11-28.** Studio checks passed (owner), except check 9 (zombie defender), skipped by the owner. It is covered by unit tests (`DefenseTest`).

What slice 5 contains in code (as built):

- Traits switched on: Running, Tail Loss, Mimicry (4 cards each per set).
- `Domain/Rules/Defense/`: `DefenseRule` interface, one class per defense (`Running`, `TailLoss`, `Mimicry`; since R1 `RunningDefense`, `TailLossDefense`, `MimicryDefense`), `DefenseOrder` (data: first [mimicry], anyOrder [running, tail_loss]), `AttackResolver`, `PendingAttack` (saved in the `attack_context` global).
- `Predation` is split: `begin()` checks the attack and uses the Carnivorous, `eat()` eats the final target.
- Application: `Attack` starts the attack and returns the defender id when the defender must choose. `Defend` answers it (`run`, `zombie`). Every usable defense must be used, so there is no decline (owner, 2026-11-28). `AttackFlow` is shared: it applies a lone defense with one choice, and eats when no defense is left.
- `Feeding::actAttack` makes the defender active and goes to `AttackResponse`. `AttackResponse` comes back to itself while a choice is left (for example Tail Loss after a failed Running), else to `NextFeedingPlayer`, which goes on from the attacker.
- The state is skipped when there is nothing to choose: no defense, or one defense with one choice (Running alone, Mimicry with one legal animal, Tail Loss with only itself).
- Zombie defender: every defense in order, each with the first legal choice (open-questions.md, items 15, 45).
- Events `attack_started` and `defense_used`, each with one log line. The client reducer handles `defense_used` by its fields (turned card, dropped card, attacker reward), not by trait.
- Client: `States/AttackResponse.ts`. One defense with a pick shows the picks at once. Several defenses: a button each. Tail Loss highlights the traits of the attacked animal. No "Use no defense" button.
- Removed: `debug_enterAttackResponse` (the real flow replaces it; `AttackResponse` needs a pending attack) and the unused `PassOnlyState` client class. Do not use `debug_goToState(42)` either.
- Tests: 140 PHPUnit tests (`DefenseTest` with every scenario of 06-testing.md, `DefenseOrderTest`).

Studio acceptance checklist (slice 5):

1. Upload `modules/` and the CSS. Start a new 2-player table. Use `debug_giveCard` for `running`, `tail_loss`, `mimicry` and a Carnivorous card (for example `poisonous__carnivorous`).
2. Running alone: attack an animal with only Running. Nobody is asked: the log shows the roll. On 4-6 the animal stays and the attacker gets nothing; on 1-3 it is eaten.
3. Tail Loss: attack an animal with Tail Loss and one more trait. The defender must tap a highlighted trait. No "Use no defense" button. The trait is gone, the defender's discard grows by 1, the attacker gets 1 blue, the animal stays.
4. Running and Tail Loss on one animal: the defender gets "Use Running" and "Use Tail Loss", and nothing else. Either order works. After a failed Running, Tail Loss must be used.
5. Mimicry with one other own animal that can be attacked: no question, the log says the attack was sent on, the other animal is eaten, Mimicry is turned.
6. Mimicry with two or more legal animals: the defender must tap one.
7. Mimicry with no legal animal (for example the only other animal has Camouflage): the attack stays, Mimicry is not turned.
8. After any attack, the feeding turn goes to the player after the attacker.
9. Zombie: make the defender a zombie (Studio debug arrow) while asked. The game uses the defenses in order (Mimicry, Running, Tail Loss), each with the first choice.
10. F5 while the defender is asked: the same buttons come back. F5 later: dropped traits and turned Mimicry look right.
11. Phone size and browser console: no problems.

### Slice 6: Pairwise traits

- Play a trait between two animals (the first UI that picks two targets). Links drawn as strips in lanes under the row, with lines up to both animals (11-frontend.md, Pairwise links).
- Communication, Cooperation (with the chain and loop guard), Symbiosis (gate and attack protection, symbiont order).
- `FoodReceivedRule` and `FoodGateRule` hooks get used. Scenario tests with a ring of 3 animals and the Symbiosis plus Cooperation timing case.

Status: **done 2026-11-30.** All Studio checks passed (owner). Added during the slice: the owner picks the order when more than one pairwise trait would fire (item 48), and the link drawing fixes. The link drawing will be redesigned later.

Changed 2026-12-13 (after the author's answer, items 48, 49, 58): the owner now picks one link at a time (and its direction), each link fires once per chain, a link carries only 1 token (changed 2026-12-28), and picks after an attack go to the owner of the animals. The text below and checklist step 6b describe the first version. New check on Studio (3 players): an attacker with Cooperation to two animals eats an animal while another player has a Scavenger with two Cooperation links. The attacker picks, then the Scavenger's owner picks, then the turn goes on.

What slice 6 contains in code (as built):

- Traits switched on: Communication, Cooperation, Symbiosis.
- `Domain/Board/Link`: a pairwise card between two animals, stored in `trait_link`. `Board::removeAnimal` removes its links and returns them, so their cards go to the discard pile with the animal.
- `PlacementRule::pairProblem`: two different own animals, not the same trait twice on one pair, no loop of a directed trait (`TraitDefinition::directed`, Symbiosis).
- `Domain/Rules/Food/`: `FoodGate` with `FoodGateRule` (`SymbiosisGate`), `FoodChain` with `FoodShareRule` (`CommunicationShare`, `CooperationShare`), registered in `BaseGame`. Every token goes through `FoodChain::give`: take food, attack and Tail Loss rewards, Scavenger. `ShareWave` holds one token's chain and is saved in the `share_context` global when the owner must pick.
- `SymbiosisTarget`: the protected animal cannot be attacked (Mimicry cannot redirect to it either).
- New state `ShareFood` (43) and use case `ShareFood`: the feeding player picks which pairwise trait runs first when more than one would fire, and who gets the red token when Communication wants more than the bank has.
- Tail Loss cannot drop a pairwise card (item 50, working rule). Scoring: 1 point per pairwise card.
- Events `pair_trait_played`, `food_shared`, one log line each.
- Client: two-tap play (first animal, then second; for Symbiosis the first is the symbiont), `States/ShareFood.ts`, links drawn as strips in lanes with SVG lines (`ui/LinkLayout.ts`, `TableView.layoutLinks`).
- Tests: 173 PHPUnit tests (`PairwiseTest`, `ShareWaveTest`, full games now play pairwise traits).

Studio acceptance checklist (slice 6):

1. Upload `modules/` and the CSS. Start a new 2-player table. Use `debug_giveCard` for `communication__carnivorous`, `cooperation__fat_tissue`, `symbiosis`. Have 3 or 4 animals.
2. Play a pairwise card: tap the card, its trait button, the first animal, then the second. A strip shows under the row, centered between the two, with colored lines up to both animals.
3. Play more links (also between far animals and on the same pair with a different trait). Lanes stack, lines do not join, the same trait on the same pair is not offered.
4. Symbiosis: the first animal is the symbiont. The arrow points at the protected animal. A link back the other way, or a ring, is not offered.
5. Communication: take a red token for one animal. The partner gets a red token too, the bank goes down by 2. With a FED partner (no fat), the token stays in the bank.
6. Communication pick: one animal with two Communication links, only 1 red token left after your take. You are asked to tap which animal gets it.
6b. Order pick: Communication and Cooperation on one pair, 2 red tokens in the bank, both animals hungry. Take a token for one: you get "Use Communication first" and "Use Cooperation first". Communication first: the bank is empty. Cooperation first: the partner gets a blue token and 1 red token stays.
7. Cooperation: the partner gets a blue token. A Carnivorous that eats gives its partner 2 blue (if it can take them).
8. Symbiosis: the protected animal cannot be attacked and cannot take food until the symbiont is FED. Then Communication can feed it right after the symbiont's token.
9. An eaten or starved animal: its links disappear, the discard count grows by the link cards too.
10. Tail Loss on an animal with a link: only its single traits are highlighted, not the link strip.
11. Phone: the row scrolls sideways with the lines. Tap a strip to zoom. F5 keeps links and lanes. Console: no errors.
12. End: each pairwise card gives 1 point.

### Slice 7: Free feeding actions

- Grazing (free, destroys a token).
- Piracy (free, must close with take food or attack, `piracy` turn flag).
- Hibernation (free, FED this turn, not two turns in a row, not in the last turn).

Status: **done 2026-12-01.** All Studio checks passed (owner). Added during the slice: items 51, 52, 53 decided, item 35 reopened (free actions after the closing action), free action buttons in the status bar.

What slice 7 contains in code (as built):

- Traits switched on: Grazing, Piracy, Hibernation Ability. Now every card face of the base game is on except Parasite, so one set has no `blank` filler left.
- `Domain/Rules/Feeding/`: `FreeAction` interface, `Grazing`, `Piracy`, `Hibernation` (since R1 `GrazingAction`, `PiracyAction`, `HibernationAction`), listed in `BaseGame::freeActions()`. `ForcedTake` holds the forced-take check (shared by `FeedingOptions` and `Grazing`).
- `Domain/Board/FeedingAct`: what the active player did in this feeding turn (Grazing cards used, the Piracy flag). Saved in the `feeding_act` global, new on every feeding turn.
- Hibernation: `TraitDefinition::fedWhenUsed`. `Animal::isFed()` is true while such a trait is used, so extinction, Burrowing, Symbiosis, forced take and fat use all see it. `last_used_turn` is stored and blocks two turns in a row.
- Piracy: the victim loses a red token first, then blue. The pirate's blue token goes through `FoodChain` (Cooperation fires, a share pick may follow, then the turn goes on). The flag `FeedingOptions::CLOSE_WITH_FOOD_OR_ATTACK` then forbids fat use and passing while food or an attack is possible, and ends the turn by itself when neither is.
- `FreeActions` use case, `TurnStep` (SharePick, Continue, Done). Feeding gets `actGraze`, `actPirate`, `actHibernate`. A free action goes back to `Feeding`, unless nothing is left (then the next player; the player has not passed).
- A player with only free actions left is not passed by the game, but may pass.
- Events `food_destroyed`, `token_stolen`, `animal_hibernated`, one log line each.
- Client: buttons "Use Grazing", "Use Piracy" (then tap the victim), "Use Hibernation" on the animal choice. A free action always shows its button, even when it is the animal's only move (a bare tap never uses it). Free actions also have buttons in the status bar without a tap: "Use Grazing (N left)" always (any grazing animal will do; N = unused Grazing traits, at most the tokens in the bank), "Use Piracy" and "Use Hibernation" when only one animal can use it. With nothing to feed or attack, the title says "may use a trait or pass". A hibernating animal shows as FED.
- Tests: 193 PHPUnit tests (`FreeActionsTest`; full games now use Hibernation and Piracy).

Studio acceptance checklist (slice 7):

1. Upload `modules/` and the CSS. Start a new 2-player table. Use `debug_giveCard` for `grazing__fat_tissue`, `piracy`, `hibernation_ability__carnivorous`.
2. Grazing: tap the animal, then "Use Grazing" (the button shows even when it is the only move). The bank goes down by 1, your turn goes on. With two Grazing animals you can graze twice in one turn, not more. Next turn it is offered again.
3. Grazing and a hungry animal: with 1 red token left, Grazing is still offered. After it the bank is empty and the turn ends (item 51).
4. Piracy is offered only on a pirate that can still eat (not FED, or FED with an empty Fat Tissue). An animal of anyone (yours too) that ate this turn and is not FED is highlighted. Tap it: it loses a red token (or blue), your pirate gets a blue token, the Piracy card is turned. Your turn goes on.
5. After Piracy: no "Use fat" and no Pass while you can take food or attack. With nothing to take, the turn ends by itself.
6. Hibernation: "Use Hibernation" on a hungry animal. It shows FED, it is not forced to eat, it survives extinction, the card is turned.
7. Hibernation next turn: not offered. The turn after: offered again. In the last turn: not offered.
8. F5 in the middle of a turn after Grazing or Piracy: the same choices come back (Grazing not offered twice).
9. Phone, console: no problems.

### Slice 8: Full base game

- To do (open-questions.md, item 14, reopened): let the defender use no defense again. Choice to make: Running and Tail Loss both optional (suggested), or only Tail Loss. Mimicry stays forced. Bring back the "Use no defense" button, `Defend::decline()` and `actDecline`, and the zombie rule.

- Zombie upgrade to level 1/2 for every state (see Zombie mode).

- Parasite (opponent's animal, +2 food need, points to the carrier's owner).
- Remaining cards. Turn all traits on. Remove the `blank` filler. The deck-size guard test must pass.
- Full scoring and tie break. Game progression number.
- Play-test full games with 2, 3, 4, 5 and 8 players.

Status: **done 2026-12-02.** All Studio checks passed (owner). What slice 8 contains in code (as built):

- Parasite switched on, so every trait of the base game is on. The `blank` filler is gone from the deck. Deck-size guard: `DeckBuilder` refuses a deck that is not exactly 84 or 168 cards (`CatalogTest`). `blank` stays in the catalog only so older Studio tables and test fakes still load.
- Parasite: only on an opponent's animal, +2 food need for the carrier, its points go to the carrier's owner (`ParasiteTest`).
- Live score now also updates after a pairwise card is played and after Tail Loss (a slice 6 / 5 gap).
- Zombie level 2 for Development and Feeding (`Application/Turn/ZombieMoves`), see Zombie mode below. `ZombieGameTest`: all-zombie games with 2, 3, 4, 5, 6 and 8 players, 3 seeds each, play to the final score.
- `FullGameTest` also runs 3 players.
- Scoring and tie break (discard pile, then shared) and game progression were already in place.

Not done in slice 8: item 14 (decline a defense) is still open and waits for the owner's choice (open-questions.md, item 14).

Studio acceptance checklist (slice 8):

1. Upload `modules/` and the CSS. Start a new 2-player table. Deck count is 84 - 12 = 72. No "Blank card" in any hand.
2. Parasite (`parasite__fat_tissue` or `parasite__carnivorous`, top face): only the opponent's animals are highlighted. After playing it, that animal needs 2 more food (label x/3), and the opponent's live score goes up by 3.
3. Live score: playing a pairwise card adds 1. Tail Loss dropping a trait takes its points away.
4. Zombie: in a Friendly table, one player quits (or use the arrow button in the Debug menu on their turn). In development the zombie plays its cards as animals, in feeding it attacks when it can, else eats, else passes. The game goes on to the end.
5. Play a whole game to the end (`debug_drainDeck` to make it short). Final scores are right; on equal points, more cards in the discard pile wins.
6. Start a 5-player table: deck count is 168 - 30 = 138.
7. F5, phone, console: no problems.

### Slice 9: Release preparation

- Localization check: no hard-coded text. English card art resolver with fallback.
- BGA review checklist, alpha publication.

Moved to `todo-list.md` (owner, 2026-12-02): analytics (T1), color-blind tokens (T2), animations (T3), final `game_interface_width.min` (T4).

Status: **done 2026-12-02** (owner closed the slice; the Studio checks below were not run yet). What slice 9 contains in code (as built):

- Localization check: `tests/Domain/LocalizationTest` (literal strings for `clienttranslate()` and `_()`, no text in rules code, no bare text in client HTML, every trait named on both sides, every listed art locale complete).
- Card art resolver: `CardArtLocale` on the server, `CardArt(imgRoot, locale)` on the client, falls back to `en`.
- Release checklist with our status: `13-release-checklist.md`. Code items done there: copyright headers, tooltips on tokens.

- `gameinfos.jsonc`: publisher BGG id 17748.
- The card sprite sheet moved to `todo-list.md` (T8).

Left for the release (owner): the Studio rows of `13-release-checklist.md` and the alpha request.

Studio acceptance checklist (slice 9):

1. Upload `modules/` and the CSS. Cards still show their art (now from `cardArtLocale`).
2. Hover (or long-press) a red, blue and fat token: each shows a tooltip.
3. Go through the "Owner" rows of `13-release-checklist.md` that are Studio checks (minified JS and CSS, spectator, replay, browsers, phone, realtime, waiting screen, dark mode).

### Slices 10 to 16: New UI and animations (done 2026-12-04)

Owner idea (2026-12-03): a new table layout, bigger cards, piles, and animations. Design decisions are in 11-frontend.md ("Seat layout", "Client build and animation decisions"). Rule: the owner sees and checks each slice on Studio before the next one starts. Layout comes before motion.

Why a rewrite first: `TableView.render()` rebuilds all HTML on every change, so no element lives from one state to the next, and nothing can move. BGA's intended way is a persistent scene that follows the data (gamedatas at load, one notification at a time after). See 11-frontend.md.

| Slice | You see | Content |
|---|---|---|
| 10 Sync (done 2026-12-04, Studio checks passed by the owner) | Nothing new, same look | Replace `render()` with `sync(state)`. One small class per object type (seat, animal, trait strip, link strip, hand card, token group). Elements are keyed by id. State is shown by CSS classes. No `innerHTML` for game objects. Link lines are redrawn after each sync. A drift check builds a fresh scene and compares it to the live one. It is off by default and turned on with `localStorage.setItem('evo_debug', '1')` (owner has not answered if wanted; default: yes). All screens of slices 0 to 9 are checked again on Studio. Checked offline: old `render()` and new `sync()` give the same DOM on 10 hand-made boards and 400 random boards (jsdom, run once from a scratch harness, not in the repo). |
| 11 Layout (done 2026-12-04, Studio checks passed by the owner) | New table | Oval seats on wide screens, one column on narrow screens (seats 2 to 8). Deck and food bar in the middle or between me and the next player. Cards 2x (not confirmed, see open-questions.md item 54). Deck pile with a big number, hand pile and discard pile per player (different icon, tilt and label), first-player marker, placeholder token images (red, blue, yellow fat). |
| 12 Cards fly (done 2026-12-04, Studio checks passed by the owner) | Motion starts | Own `Motion` code on `Element.animate`, not `bga-animations` (see 11-frontend.md). Dice show and vanish (values come from `foodBankRolled`). Animal and trait cards fly to their place with their final turn. Opponent cards fly face down from their hand pile and flip on arrival. Parasite flies to the other player's animal. |
| 13 Food flies (done 2026-12-04, Studio checks passed by the owner) | Tokens move | Red tokens appear in the middle when the bank is set. Red token flies to the animal. Blue tokens fly from a supply box, one at a time in order. Piracy: the token flies from animal to animal. |
| 14 Death (done 2026-12-04, Studio checks passed by the owner) | Animals die | The animal leaves the row. Its traits and links turn face down and fly to the owner's discard pile. The pile count grows. Neighbors slide to close the gap. |
| 15 Dealing (done 2026-12-04, Studio checks passed by the owner) | Cards come from the deck | See "Slice 15: Dealing" below. |
| 16 Attack arrow (done 2026-12-04, Studio checks passed by the owner) | Who attacks whom | See "Slice 16: Attack arrow" below. |

Rules for slices 12 to 16:

- Every animation follows `bgaAnimationsActive()` and the reduced-motion setting. With animations off the end state is the same.
- Handlers return a promise, so BGA runs one notification at a time.
- Only `transform` and `opacity` are animated.
- Link lines are hidden during a flight and redrawn after it.
- A page reload (F5) builds the final state with no animation.
- Animations never decide a rule. They only show what the server decided.
- All lengths are in `src/ts/ui/AnimationTimings.ts`.

### Slice 15: Dealing (done 2026-12-04)

Not in the owner's first list of 15 points. Added after slice 13 (2026-12-04).

Idea (owner): dealing is one action, not one card to one player after the other as at a real table. Every player's cards leave the deck at the same moment.

- Me: my cards fly from the deck pile to my hand, one after another with a short gap. Each turns face up as it lands.
- Other players: their cards fly face down from the deck pile to their hand pile, at the same time, also one after another with the same gap.
- Counts: the deck number goes down and each hand count goes up as a card lands (like the discard count in slice 14).
- Source of the data: the event `cardsDealt` (one message per player: `count`, `hand_count`, `deck_count`, and my own cards in `_private`).
- How to make it parallel: BGA runs messages one at a time. The `cardsDealt` handler starts its flights and returns at once, without waiting. The next message that is not a deal waits until all deal flights are finished, so the screen never runs ahead of the flights.
- Many cards: the first deal of an 8 player game is 48 cards. Use a short gap (about 100 ms) and keep the whole deal near 2 s. Both numbers go into `AnimationTimings.ts`.
- Cards of other players are card backs, so no new art.
- Same switches as the other animations (animations off, reduced motion). A page reload shows the final state.

As built (`DealFlights`, `src/ts/ui`):

- BGA holds every notification that has a log text for at least 500 ms, so the deals of 8 players would start 0.5 s apart. So the server sends `cardsDealt` without a log text (the "draws N cards" lines are gone from the log, 2026-12-04), and BGA adds no minimum (1 ms). `notif_cardsDealt` starts its flights and returns at once.
- The other `notif_` methods wait for `DealFlights.settled()` first. They are wrapped on the prototype at the end of `Game.ts` (they stay normal prototype methods, where BGA looks for them).
- First version (2026-12-04) used a second `setupPromiseNotifications` call with a plain object for the deal. The owner saw no deal animation on Studio, so it was replaced by the standard way.
- The first deal of a game comes with the game data (`setup`), so it has no flights.
- My cards: hidden in my hand while they fly (`evo-flight-hidden`), then shown as each lands. The ghost is a card back that turns over (rotateY) on the way.
- Other players: one card back per dealt card flies to their hand pile.
- The deck number stays at the old value and goes down by one for each landed card (all players together). The hand pile numbers count up. When the last flight ends, the real numbers are written.
- Lengths in `AnimationTimings.ts`: `dealFlight` 1 s, `dealGap` 0.2 s. An 8 player deal of 6 cards: 5 x 0.2 + 1 = 2 s.
- Not checked on BGA: that a notification without a log text really gets no 500 ms minimum.

### Slice 16: Attack arrow (done 2026-12-04)

Problem (owner): today a player cannot see which animal tries to eat which animal. Rule texts and the log say it, the table does not.

Decided with the owner (2026-12-04). The look can change later.

- Arrow: a thick red line with an arrow head, from the middle of the attacker's animal card to the middle of the target animal card. It grows in about 0.8 s and stays while the defender decides.
- No defense possible: the arrow stays visible about 1.2 s before the animal is eaten, so the players can read it.
- Running: the arrow stays and the die shows over the defender (built in slice 12). Escaped: the arrow fades. Failed: the eating follows.
- Mimicry: the arrow head moves to the new target.
- Tail Loss (a trait is dropped): the arrow fades. Nothing more is shown (a flight of the dropped card is in the to-do list).
- Eaten: the victim's cards fly to the discard pile (slice 14) and the arrow fades as they leave.
- Escape and dropped trait show only the fade, no extra mark (owner). The arrow is red only, with a thick line and a head, no second mark (owner: no more annotation).
- Data: the screen keeps one value, "current attack" (attacker animal, target animal). `attackStarted` sets it. `defenseUsed` with a redirect (`new_target_id`) changes the target. An escape, a dropped trait and `animalEaten` clear it. On a page reload the state arguments of `AttackResponse` (`attackerId`, `targetId`) set it. It lives in the client view model (`src/ts/core`), with a reducer test as for the other events.
- Place: an SVG layer inside the scrolling field, so the arrow moves with the field. It is drawn again after every sync and on resize, like the link lines.
- Times: new lines in `AnimationTimings.ts` (draw, hold, fade).
- Checked in the code before building: `Attack.run` publishes `AttackStarted` first, then `AttackFlow.proceed` publishes `DefenseUsed` (for a defense with no choice) or `AnimalEaten`, or stops and waits in the state `AttackResponse`. A failed defense (`failed`) goes on to the next defense or the eating. The state arguments `attackerId` and `targetId` go to every client.

As built (`AttackArrow`, `src/ts/ui`):

- `BoardState.attack` (attacker animal, target animal, or null). `attackStarted` sets it, the state `AttackResponse` sets it again (`attackShown`, also after a reload), `defenseUsed` with `redirected` sets the new target, `escaped` and `trait_dropped` clear it, `animalEaten` clears it, `turnStarted` clears it.
- The arrow lies above the animal cards (its layer has z-index 200, the animal cards 100). It was below them for a while after the trait cards became whole cards (owner found it, 2026-12-04).
- The arrow is an HTML element (a shaft and a head, turned around its left end) in an overlay inside the scrolling field. It is placed after every table change and on resize. The tip stops 40 px before the middle of the target card.
- `attackStarted` waits until the arrow is drawn (0.8 s). Before a defense or the eating is shown, `AttackArrow.hold` waits until the arrow has been fully drawn for 1.2 s. So with no choice for the defender the arrow is seen for about 2 s in all. While a human defender decides, the arrow just stays.
- A redirect moves the arrow to the new target in 0.6 s. The end of the attack fades it in 0.4 s, at the same time as the victim's cards leave.
- Lengths are in `AnimationTimings.ts` (`attackDraw`, `attackHold`, `attackRetarget`, `attackFade`).
- With animations off the arrow just appears and disappears.

## Zombie mode (a player who left)

BGA calls `zombie()` of the current state for a player who quit or ran out of time. BGA asks for level 1 (a random legal move) or level 2 (the move with the best immediate gain), and the level is set in the Game Metadata Manager. Test it with the arrow button in the Studio debug menu, or by quitting a Friendly table as one player.

What we have since slice 8 (level 2, the best immediate gain, `Application/Turn/ZombieMoves`):

| State | Zombie does |
|---|---|
| Development | Plays its first card as a new animal at the end of the row (an animal is worth 2 points, more than any trait). Passes when the hand is empty. |
| Feeding | Attacks when it can (2 tokens). Else feeds its first hungry animal, else stores fat, else passes. Uses no free actions. |
| AttackResponse | Uses every defense in order, first legal choice (open-questions.md, items 15, 45). |
| ShareFood | First move: Communication before Cooperation, then links in the order played. |

Plan:

- Every slice keeps a working zombie (definition of done, rule 7).
- Upgrade to level 1 or 2 once the moves are complete (slice 8), so the bot is written once for all traits. Target: level 2 where it is cheap (feed hungry animals first, attack when it can eat, play traits that add points), random among the rest.
- Slice 9 sets the zombie level in the Game Metadata Manager.

## Order and dependencies

```mermaid
flowchart LR
  S0[0 Skeleton] --> S1[1 Animals and food]
  S1 --> S2[2 Fat Tissue]
  S1 --> S3[3 Carnivorous]
  S3 --> S4[4 Target rules]
  S3 --> S5[5 Defenses]
  S2 --> S6[6 Pairwise]
  S5 --> S7[7 Free actions]
  S6 --> S7
  S4 --> S8[8 Full base game]
  S7 --> S8
  S8 --> S9[9 Release prep]
  S9 --> S10[10 Sync]
  S10 --> S11[11 Layout]
  S11 --> S12[12 Cards fly]
  S12 --> S13[13 Food flies]
  S13 --> S14[14 Death]
  S14 --> S15[15 Dealing]
  S14 --> S16[16 Attack arrow]
```

Slices 2 and 3 do not depend on each other. We can do them in either order. Slice 5 needs slice 3.

## Open items for the plan

- The extension system exists from slice 0, but the first real extension waits for the owner's list (open-questions.md, item 16).
- Slices 2 to 7 use the card art that is already in `img/cards/en/`. Slice 1 needs a placeholder face for the `blank` card.
