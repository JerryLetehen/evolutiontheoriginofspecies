# 11 - Front-end

Status: draft. Decisions below come from the owner (2026-11-27). Open items are at the end.

Client code is TypeScript (source in `src/ts`, SCSS in `src/scss`, built files committed). Layers: 05-architecture.md (Client) and 10-design-and-pseudocode.md (section 8).

## Decided

| Topic | Decision |
|---|---|
| Layout | My area at the bottom. Opponents above. Wide screen: seats on an oval. Narrow screen: one column. See "Seat layout" below (decided 2026-12-03). Each area scrolls by itself if it gets wide. |
| Playing a card | Click the card in the hand, then click where it goes. Buttons choose the use: "as animal", "as top trait", "as bottom trait". |
| Reading traits | Under each animal, show only the strip of the chosen trait. Zoom the full card on hover (mouse) or long press (touch). |
| Reading a hand card | Each card in my hand has a small "i" button (top right). It opens the zoomed card, also when a card click means "select". Every zoomed card (hand card, animal, played trait) has a round turn button (⟳) on the top right corner of the card. It flips the picture 180 degrees to read the bottom trait. The turn exists only in the zoom. The hand card never turns. |
| Orientation | Every player sees every card the same way up. Nothing is turned toward a seat, unlike the real table where each player faces their own cards. Only the face rule turns a card: a trait played from the bottom side is rotated 180 degrees (03-traits.md). That rotation is the same for all viewers. (decided 2026-11-27) |
| Player panels | BGA's player panels (top right, above the game on phones) show our cards in hand, cards in the discard pile and the first player marker. A player who passed in the current phase has a grayed panel. The panel score is a live score: the points if the game ended now, updated when animals or traits are played or die (decided 2026-11-27). |
| Phone | Must work well from the start (decided 2026-11-27). Touch first, desktop second. |

## Phone (BGA facts)

From the BGA page "Your game mobile version":

- BGA supports phones and tablets. Games are expected to work on touch screens.
- `game_interface_width.min` is the smallest width where the game is still usable. Default 740 px. Below it, BGA scales the game down (`autoscale: true`). Scaling is not a replacement for a layout that fits narrow screens, and heavy scaling can crash iOS WebKit.
- Below 490 px the player panels may leave the two-column layout.
- On phones BGA moves player panels above the game and adds `mobile_version` to `#ebd-body`. It adds `touch-device` or `notouch-device` too.
- Do not hide required information behind hover. Give a touch alternative.
- Use Pointer Events, not mouse-only events. Prefix hover-only CSS with `.notouch-device`.

Rules for the client, because the phone is first-class:

1. Design for a narrow screen first. Add desktop layout on top.
2. Every action works by tap. No drag and drop, no hover-only information.
3. Use Pointer Events. Hover CSS goes under `.notouch-device`.
4. Tap targets are large enough for a finger. Animal areas scroll sideways inside their row.
5. Use responsive CSS. Do not rely on autoscale to fit a wide layout.
6. Test every screen on a phone-size window in Studio before it counts as done.
7. Keep BGA's `mobile_version` and `desktop_version` classes for layout-specific CSS.

Consequences for us:

- Click-then-click (decided above) works on phone and desktop. No drag and drop needed.
- The zoom on hover needs a long-press version. Required info (trait names) must also be readable without zoom.
- `gameinfos.jsonc` currently says `min: 740` with autoscale. Phone first means a smaller minimum. Start with 540 and lower it only if the layout really fits. Change it when the layout exists.

## Screen parts

```
+--------------------------------------------------+
| BGA top bar, action bar (buttons from getArgs)   |
+--------------------------------------------------+
| Food bank (red tokens) | Deck count | Turn info   |
+--------------------------------------------------+
| Opponent areas, in turn order                    |
|   [Animal card back + trait strips + tokens]...  |
+--------------------------------------------------+
| My area                                          |
|   [Animal ...] [Animal ...]                      |
+--------------------------------------------------+
| My hand (fan or row)         | My discard count  |
+--------------------------------------------------+
```

BGA already shows player panels (name, score). We add per-player counters there: cards in hand, cards in the discard pile, the first player marker (`src/ts/ui/PanelView.ts`).

## Seat layout (decided 2026-12-03, owner)

- Wide screen (PC monitor): my area at the bottom center. The other seats sit on an oval around the table, evenly spaced. The turn order after me runs up the left side, over the top, and down the right side (clockwise on screen, changed 2026-12-07, owner; first built counterclockwise). 2 players: the opponent at the top. 3 players: upper left, then upper right. This holds for 2 to 8 players.
- Narrow screen (phone): one column. My area at the bottom. The next player above me, the next above that, and so on. The player right before me in turn order is at the top.
- Deck and food bank: in the middle of the oval on a wide screen. In the column they form one bar between my area and the next player's area.
- Every seat keeps its own sideways scroll when its animal row gets wide.
- Draft schema: shown in chat on 2026-12-03 (seats 2 to 8, wide and narrow).

### Seat layout, as built (slice 11)

- Switch: from 1100 px wide the seats sit on an oval (grid). Below that, one column. Constant `$evo-ring-min` in `Game.scss`.
- Column (narrow): the furthest player on top, then the others in turn order down to the player right after me, then the center, then me, then my hand. DOM order is the column order.
- Oval (wide): `src/ts/ui/SeatRing.ts` gives each other player a column (1 to 3) and a row (1 top to 4 low) from an even spread on an oval. 2 players: one column, the opponent on top. 3 players: two columns, next player on the left. 4 or more: three columns. Me is always the bottom row across the whole width. The center sits in the middle column. Empty rows have no height.
- A spectator sees the first seat at the bottom.
- Card size: `--evo-card-w` is 128 px (under 740 px wide) and 168 px (740 px and wider), twice the first design. Heights, strips, tokens and piles follow it. It is one variable, so the size can change in one place. The owner has not confirmed "twice, on every screen" (open-questions.md, item 54).
- Center: turn, deck pile with a big number, red tokens of the food bank (one picture per token, in a grid 6 columns wide, owner 2026-12-04) with the count, and a blue token supply box.
- No boxes (owner, 2026-12-04): seats, the center and my hand have no panel behind them. Cards lie on the table. Only small labels (player name, turn, "My hand", food bank) have a light background. The name label has the player's color as its border.
- The whole playing field scrolls sideways, not the single seats (owner, 2026-12-04). A seat is as wide as its piles and animals. The field is as wide as its widest seat. Oval columns are as wide as their widest seat; free space goes between the columns (not `1fr`: with a max-content grid, `1fr` makes every column as wide as the widest). The hand below is outside the scrolling field.
- Piles and animals are one group, centered in the seat, so the piles stand next to the first animal. Seats stay centered also when the field is wider than the screen (owner, 2026-12-04). Whenever the field's width changes, `TableScene.centerWhenWider` moves the view to the middle of the field, so the centered seats are in sight. After that the player scrolls by hand. The widest seat reaches out to both sides.
- Piles: half as wide as a table card, card backs with a big number, in a row at the bottom left, before the animals, so a seat grows sideways, not down. The discard pile is left of the hand pile. They stand at the bottom of the seat body (owner, 2026-12-15), so they stay in the same place however big the animal view grows (owner, 2026-12-14). Deck: straight stack. Hand (other players only, I see my hand below): a plain card back with the small card shadow, straight (no tilt, no stack layers, owner 2026-12-04), label "Hand". Discard: flat, gray, dashed outline, label "Discard". An empty pile is faded.
- First player: a "First player" badge with a flag next to the name and a gold frame on the name label.
- Token art: `img/tokens/red.svg` (circle), `blue.svg` (square), `fat.svg` (diamond). Placeholders. Same file names for final art.
- Not yet: pile stacks do not grow with the count; the blue supply shows no count (no rule says it is limited).

## Client build and animation decisions (decided 2026-12-04, owner)

- The table is a persistent scene, not a redraw. One function, `sync(state)`, creates what is new, updates what stays, removes what is gone. Setup and page reload use the same function. Replaces `render()` (slice 10 in 12-implementation-plan.md).
- Elements are keyed by id (card id, animal id, player id). Animal ids do not change when a row is renumbered, only `position` does (checked in `BoardView.removeAnimal`).
- Food tokens stay counts in the data. A token flight uses a temporary copy.
- The state change decides the end state. The flight is one generic motion per kind of change (card to place, token to animal, animal leaves). The notification does not choose a special flight for each reason (eaten, poison, extinction).
- Several tokens from one effect (for example a Cooperation chain) fly one at a time, in order.
- A card played from a hidden hand flies face down from that player's hand pile and turns on arrival.
- Layout slide (owner, 2026-12-10): nothing on the table jumps. Whenever the scene changes (a card leaves the hand, an animal is added or dies, a trait is added, food moves), every part that has an id slides from its old place to its new one in `rowSlide` (0.6 s). One class does it for all changes: `LayoutSlide` (`src/ts/ui/LayoutSlide.ts`), called from `TableView.sync`. Parts: seats, name labels, pile groups, animal stacks, trait cards, pairwise strips, the center, the hand and its cards. A part inside another moving part moves only by the difference. The lines between pairwise cards fade in when the animals arrive. The table height changes smoothly too. The slide starts at the end of the task that changed the scene, after the flights have read where their targets are. A new part has no old place, so it does not slide. When a trait is added, the animal and its older traits slide too: the real ones are hidden under the flight, so the flight slides their copies by the same move (`CardFlights`, old places read in `prepare`). No slide when animations are off.
- An animal that leaves a row: the others slide to close the gap (the same layout slide).
- Link lines are hidden during a flight and redrawn after it.
- Owner asked for front-end best practice: small classes per object type, CSS classes for state, CSS variables for sizes, only `transform` and `opacity` animated, animations obey the BGA animation setting and reduced motion.
- Libraries (changed 2026-12-04, slice 12): our own small code, not `bga-animations`. It uses the browser's `Element.animate` (the same base as `bga-animations`). Reasons: our scene already keeps one element per card, so a flying copy over a fixed layer is simple, and it can be checked offline in Chrome. BGA's libraries stay possible for later. The switch is `bgaAnimationsActive()` plus the system's reduced-motion setting (`Motion.enabled`).
- Dice: values come from the `foodBankRolled` event (`dice`, `bonus`, `size`). The server rolls. The client only shows it.
- Built in slice 10 (`src/ts/ui`): `TableScene.sync(input)` is the one entry. Views: `InfoView`, `SeatView`, `AnimalStackView` (in `AnimalView.ts`), `TraitStripView` and `LinkStripView`, `HandView`. `dom.ts` has `ViewList` (one view per key, kept while the key stays in the data) and `placeChildren`. `TableView` only handles clicks, zoom and resize. Types are in `TableTypes.ts`, shared helpers in `TableFormat.ts`.
- No view creates its fields from constructor parameters in a field initializer. Do it in the constructor body (a field initializer runs before parameter properties under newer build targets).
- Player names go in with `textContent`, so they cannot inject HTML.
- Drift check: off by default. Turn it on in the browser console with `localStorage.setItem('evo_debug', '1')`, then reload. After every sync it builds a fresh scene from the same state and warns in the console (`[evolution] screen differs from a fresh build: ...`) at the first difference. Class order and measured values (strip places, lane height, line paths) are ignored.
- Animation lengths (owner, 2026-12-04): all times are in one file, `src/ts/ui/AnimationTimings.ts`, in milliseconds. `SPEED_FACTOR` scales all of them (1 = as written, 2 = twice as slow). They are twice the first values: dice 0.5 s in, 2 s hold, 0.5 s out; a card flight 1.1 s; a token flight 0.9 s; a dying card 1 s (140 ms apart); a row slide 0.6 s. Change a number, then run `npm run build:ts`. Easings (owner, 2026-12-10): the easing of each animation is in `src/ts/ui/Easings.ts` (`EASING`, picked from the named easings of easings.net in `EASINGS`). All animations use easeInOutCubic. The link lines fade in with a straight line. Do not use an overshoot easing (Back) on a cut. Other numbers in the animation text below are the first values.
- Built in slice 12 (`src/ts/ui`):
  - `Motion`: the fixed layer over the page and the on/off switch.
  - `DiceTray`: the dice of the food bank roll appear over the center (0.25 s), stay 1 s, and vanish (0.25 s). Values come from `foodBankRolled` (`dice`, `bonus`). Drawn with CSS, no art. The bank grows after the dice are gone.
  - The Running defense also rolls a die: one die over the defending animal, with a green ring when the animal escapes and a red ring when not. The value is `roll` of `defenseUsed` (shown only when it is above 0).
  - `CardFlights` with `GhostCard`: a played card flies in 0.55 s from where it was to where it lands. Use: `prepare` before the scene changes, change the scene, `await run()`. The real target stays hidden (`evo-flight-hidden`) during the flight.
  - Start: my card starts at its place in my hand. Another player's card starts at their hand pile (half size, grows on the way).
  - Animal: my card turns over on the way and lands back side up. Another player's card is a back side already.
  - Trait or pairwise card: it lands front side up as a strip (the card is cut down to the strip; a bottom trait turns 180 degrees with the whole card, and the cut then comes from the top edge of the card picture). Another player's card turns over on the way, so its face shows on arrival.
  - A Parasite on another player's animal flies the same way, to that animal.
  - No flight when the start or the target is not found (the card just appears).
- Built in slice 13 (`TokenFlights`, `src/ts/ui`):
  - A new food bank: after the dice, its red tokens pop in one after the other (at most about 0.5 s in total).
  - A token that is new on an animal flies in 0.45 s from its source, with a small bump on the way. Which tokens are new is found by comparing the token elements of that animal before and after the change.
  - Sources: red tokens from the food bank (taking food, Communication). Blue tokens and fat from the blue supply (Cooperation, eating, Scavenger, a defense that gives the attacker food). Piracy: from the victim's animal.
  - Several new tokens from one event fly one at a time, red first, then blue, then fat.
  - Grazing: a red token flies from the middle to the Grazing card and fades out there (`TokenFlights.prepareDestroy`, `grazingFlight` in `AnimationTimings.ts`).
  - A stolen token that is lost (Piracy outcome `lost`), or tokens that only leave (eaten animal, fat turned into food), have no flight yet.
  - Same switches as slice 12 (animations off, reduced motion).
- Built in slice 14 (`DeathFlights`, `src/ts/ui`):
  - A dying animal (eaten, poison, extinction): its cards (trait strips, pairwise cards on it, and the animal card) turn back side up and fly to the owner's discard pile. They start 70 ms apart and take 0.5 s each. The count on the pile goes up by one as each card lands.
  - The animals that stay, the name label and the piles slide to their new places (the layout slide, 0.6 s). Link lines of that row are hidden until the row is closed up.
  - When an animal is eaten, its cards leave first, then the attacker's food flies in.
  - The pile's place is read after the scene changed, because the group around it moves when the row gets narrower. It is read before the slide of the neighbors starts: an element that is sliding reports its old place at the start of the slide, so the cards would aim at the old place and miss the pile (bug found by the owner, 2026-12-04).
  - Rule for every flight: read the target's place from a layout that has no running transform on it, and read all targets before starting any slide.
  - The view of a scrolling field now moves by half of the change in width when the field grows or shrinks (so what the player sees stays still). Only the first time it goes to the middle of the field.
  - Tail Loss (owner, 2026-12-04): the dropped trait card (it may be the Tail Loss card itself) flies from its place under the animal to the owner's discard pile, turns back side up, and the pile count goes up by one. The other trait cards of that animal slide to their new places (`DeathFlights.prepareDrop`). Then the attacker's food flies in.
- The extinction is one action (owner, 2026-12-04). All animals that die at the end of the feeding phase come in one notification `animalsDied` (from the domain event `extinction`), without a log text. The client removes them in one change and all their cards fly at the same time (`DeathFlights.prepare` takes a list). The cards of one player start at most `deathStaggerTotal` apart. The log has one line per player and cause, sent as `extinctionLog` (no client handler): "An animal of X dies of hunger", "3 animals of X die of hunger", and the same for poison. The single `animal_died` events stay for stats and the live score, and have no notification.
- Wanted from the owner's list (2026-12-03): dice animation; cards 2x; card flies to its place with its final turn; a dead animal's cards flip and go to the discard pile with a big count on it; hand pile and discard pile look different; first player marker; deck pile with a big number; blue token supply; red tokens appear in the middle; red token flies to the animal; Piracy token flies animal to animal; placeholder token images with a yellow fat token to come from the owner.

## Pairwise links (decided 2026-11-29, owner)

```
   [ A ]        [ B ]        [ C ]        [ D ]
    | |          |            | |          |
    | +---[Coop]-+            | |          |      lane 1: A~B
    |                         | +--[Com]---+      lane 1: C~D
    +----------[Sym]----------+                   lane 2: A~C
```

- Each pairwise card shows as a strip (the chosen face, like a trait strip) in a lane under the owner's animal row, centered between the two points where its lines enter the animals (owner, 2026-12-14; with several links these points are not the animal centers). Two strips side by side in one lane never touch: the right one moves right (`pairwiseGapBetweenStripsInLane`).
- From the strip, bold lines go sideways to the point under each linked animal, then straight up to the bottom of the animal card.
- Lanes: a new link goes in the highest lane where it does not overlap another link. Links that do not overlap share a lane.
- Several links into one animal: the entry points are spread along the bottom edge, so lines never sit on top of each other.
- Lines cross, but never join: no dot at a crossing.
- One line color per trait: Communication blue, Cooperation green, Symbiosis gold.
- Symbiosis (owner, 2026-12-14): no arrowheads. A picture sits on the vertical line to each animal, right under the animal (owner, 2026-12-14; the lanes of a row with Symbiosis start below the pictures, so a picture never covers a strip): a crocodile on the line to the symbiont (the protector), a bird on the line to the protected animal. Files: `img/symbiosis/crocodile.png` and `bird.png`, cut from the card art, both 128 x 128 with transparent padding, so both show at the same size. They are placeholders until better art comes. Size, place on the line and opacity are set in `TABLE_LAYOUT` (`symbiosisIconSize`, `symbiosisIconGap`, `symbiosisIconOpacity`). Tap a picture: a note says what that animal does (text from the card: the protected animal cannot be attacked while the symbiont lives, and takes food only after the symbiont has been fed).
- Phone: an animal row with links scrolls sideways and does not wrap, so lines never break across rows.
- Tap a strip: zoom the card, as with traits.
- Build: `SeatView` keeps the row and the lane area. After each sync it measures where the animals and strips are and draws the lines in one SVG layer over the row (`SeatView.layoutLinks`). It measures again on resize and on every board change. Lanes and line paths are screen-only code in `src/ts/ui`, never rules.
- Playing a pairwise card: tap the card, then the first animal, then the second. For Symbiosis, the first animal is the symbiont.
- Passing food on (owner, 2026-12-13, open-questions.md item 48), state `ShareFood`: every strip that can fire now is selectable. Status bar: "You must choose which pairwise trait to use".
  - A strip with one direction: tap it, and it fires.
  - A strip that can go both ways (food on both ends): tap the animal that gets the food. That works when only this strip can feed that animal; such animals are marked.
  - Otherwise tap the strip first. Then its two animals are marked, the status bar says "You must choose which animal gets the food", and a Cancel button goes back.
  - No arrows on the lines.
  - Other players see "X must choose how food is passed on". X may not be the player whose turn it is (item 58).
- Lanes in detail: each link, in the order played, takes the highest lane where its span does not overlap a link already there. Spans that only touch at one animal may share a lane, because their lines enter that animal at different points.
- Entry points: on each animal, lines from partners on the left enter on the left side, lines from partners on the right on the right side. On each side, the line of a deeper lane enters farther from its partner, so it does not cross the horizontal line of a shallower lane.

## Table details (as built)

Moved here from code comments (refactor R2).

- Traits sit above the animal, the newest on top (owner, 2026-11-27).
- A trait card is a whole card (owner, 2026-12-04), not cut to a strip. It lies under the animal card and is shifted up, so only its top strip shows, at the same places as the cut strips before. The newest trait is at the top of the stack, the oldest next to the animal, and an older card lies above a newer one. A bottom trait is the same picture turned 180 degrees. Build: `AnimalStackView` sets `--evo-traits` on the stack (room on top) and `TraitStripView.place` sets `--evo-up` and the z-index on each card. The visible part and the gaps are set in `src/ts/ui/TableLayout.ts` (see "Layout numbers" below). The trait card has no background, and its shadow follows the picture (`drop-shadow`). Its box is cut to the visible strip (`overflow: hidden`, height `--evo-strip-h`), because the animal card is shorter than a full card.
- The animal card lies on its side (owner, 2026-12-09): the card back is turned 90 degrees to the left and scaled down so it is as wide as an upright card (`--evo-card-w`). Its height is `--evo-animal-h` (card width / 1.4642), which saves vertical space. The back picture is a `::before` that turns; tokens and the food label stay upright. A flying trait card is cut down to its strip in the last 40% of the flight (the cut is a `clip-path` on both faces of the card, so it turns with the card; a fixed clip on the outer box would cut the 3D flip), so no part of it shows below the shorter animal card (`CardFlights`). A played card moves, rotates and scales together over the whole flight, around its center (owner, 2026-12-10): the animal turns 90 degrees left, a bottom trait turns 180 degrees clockwise (the whole card, not only the picture), other cards do not turn (`CardFlights.path`). The cut timeline stays: a trait in the last 40%, a pairwise card over the whole flight. A flying animal card also shrinks to its sideways size, and turns upright on the way out when it dies (`DeathFlights`).
- Pairwise cards are not changed: they stay cut strips in the lanes under the row (owner, 2026-12-04).
- Layout numbers (owner, 2026-12-04): all in `src/ts/ui/TableLayout.ts` (`TABLE_LAYOUT`). Change a number, then run `npm run build:ts`. `traitVisibleShare` (0.2) is the part of a trait card that shows and how far each trait card is shifted up. `traitGap` (2 px) is the space between two shown trait strips. `pairwiseVisibleShare` (0.2) is the part of a pairwise card that shows (the cut). `pairwiseGapToAnimals` (8 px) is the space between the animals and the first row of pairwise cards. `pairwiseGapBetweenRows` (4 px) is the space between two rows of pairwise cards. They go to the stylesheet as CSS variables (`--evo-trait-share`, `--evo-trait-gap`, `--evo-link-share`, `--evo-link-gap-animals`) set on the table element, and the line drawing in `SeatView` reads the row gap.
- Flights: a played trait card flies as a whole card, with no cut (owner, 2026-12-04), and lands under its animal. The flying card is in a layer above the page, so the cards that lie above it at the end (the animal and its older trait cards) are copied into that layer, on top of the flying card, exactly over the originals (`CardFlights.coversOf`). The copies are removed when the flight ends. The layer has the table's sizes (`@mixin evo-sizes`, `applyTableLayout`) so the copies look the same. A pairwise card still flies cut down to its strip. A dying trait card starts from its visible strip.
- A flying card has no shadow (owner, 2026-12-04). A box shadow does not turn with the card picture (a bottom trait turns 180 degrees) and stayed as a gray rectangle. The cut to a strip is a `clip-path` on the two faces (`GhostCard.cutAnimations`).
- The trait name text under each trait strip is off (owner, 2026-11-27): the art shows the name. The name stays in the title and aria-label for screen readers.
- Seat order on screen: see "Seat layout" (replaces the old "opponents first, my row last" rule, 2026-12-03).
- Tap a trait or any card to see it big. This is not a move. Same on touch and mouse.
- Feeding: every trait action (Grazing, Piracy, Hibernation, Carnivorous, Fat Tissue) starts the same way: tap an animal, then pick the action from its buttons. No action runs on a bare tap, not even taking food when it is the only move: the tap marks the animal and shows its buttons (for example Take food) and Cancel, so a misclick costs nothing. The target tap of an attack or Piracy still sends at once. There are no trait buttons in the status bar. The status bar has only Skip round, End turn and Cancel. The title tells the player to tap an animal.
- A Grazing card that was used shows as used (gray, with the arrow) for the rest of that feeding turn. It is ready again when the turn ends (event `traits_recovered`, notification `traitsRecovered`). The server snapshot counts Grazing used in the current turn as used, so a reload shows the same.
- After a move is sent, highlights and buttons clear at once, so nothing stays clickable while the server answers. If the server refuses the move, the state shows its choices again.
- Play as animal: the "Play as animal" button is the confirm step. The animal goes to the right of the last one, with no place choice (owner, 2026-12-03). The place markers (`+`) are gone.
- AttackResponse: the input comes from the defense kind, not from the trait (`none` is a button, `animal` a tap on an animal, `trait` a tap on a trait of the attacked animal). One defense with a pick: the picks show at once. Several defenses: a button each, then the pick.
- Safety: player names are typed by users, so they are always escaped before they go into HTML. Only hex colors from BGA go into styles; anything else falls back to black. Card types come from our own catalog (letters, digits, underscores).
- The client view model copies a few server orders so it draws the same result: the first empty Fat Tissue gets a token, the last filled Fat Tissue is emptied first, and a row is renumbered 1..n like `removeAnimal`, and a new animal goes last like `Board::addAnimal`.

## Open items

- Animal display: what is shown on an animal, and in what order. Food tokens on the animal (red, blue, yellow) and the "fed" state.
- Attack and defense prompts: how the defender sees the choice (forced Mimicry target, Running, Tail Loss).
- Animations: decided in "Client build and animation decisions". Open: the drift check (dev-only scene comparison) is on by default until the owner says no.
- Log texts and notification payloads.
- Accessibility: color-blind support. Red, blue and yellow tokens need shapes or labels.
- Sound: none for now.
- Final `game_interface_width.min` value, measured on a real layout.

## Zoom on a phone

- `game_interface_width.min` is 740, so on a phone (iPhone 14 Pro: 393 px) BGA zooms the game area with CSS zoom (about 0.53). Browsers disagree on what `getBoundingClientRect` returns inside a zoom, and the link strips, link lines and attack arrow are placed with CSS pixels from those measurements. On the phone the strips were off center and the lines were off (owner, 2026-12-04).
- Rule: any measurement that is written back into the table (`SeatView.layoutLinks`, `AttackArrow`) reads rects through `logicalRect` (`src/ts/ui/Rects.ts`). `Game.ts` sets the reader to BGA's `getBoundingClientRectIgnoreZoom`. Flights read visual rects and draw in a layer outside the zoom, so they still use `getBoundingClientRect`. Not yet checked on a phone: flights while zoomed.
