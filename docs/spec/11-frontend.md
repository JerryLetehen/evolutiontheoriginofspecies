# 11 - Front-end

Status: draft. Decisions below come from the owner (2026-11-27). Open items are at the end.

Client code is TypeScript (source in `src/ts`, SCSS in `src/scss`, built files committed). Layers: 05-architecture.md (Client) and 10-design-and-pseudocode.md (section 8).

## Decided

| Topic | Decision |
|---|---|
| Layout | My area at the bottom. Opponents above, in turn order. Each area scrolls by itself if it gets wide. |
| Playing a card | Click the card in the hand, then click where it goes. Buttons choose the use: "as animal", "as top trait", "as bottom trait". |
| Reading traits | Under each animal, show only the strip of the chosen trait. Zoom the full card on hover (mouse) or long press (touch). |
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

## Pairwise links (decided 2026-11-29, owner)

```
   [ A ]        [ B ]        [ C ]        [ D ]
    | |          |            | |          |
    | +---[Coop]-+            | |          |      lane 1: A~B
    |                         | +--[Com]---+      lane 1: C~D
    +----------[Sym]----------+                   lane 2: A~C
```

- Each pairwise card shows as a strip (the chosen face, like a trait strip) in a lane under the owner's animal row, centered between its two animals.
- From the strip, bold lines go sideways to the point under each linked animal, then straight up to the bottom of the animal card.
- Lanes: a new link goes in the highest lane where it does not overlap another link. Links that do not overlap share a lane.
- Several links into one animal: the entry points are spread along the bottom edge, so lines never sit on top of each other.
- Lines cross, but never join: no dot at a crossing.
- One line color per trait: Communication blue, Cooperation green, Symbiosis gold.
- Symbiosis: an arrowhead only at the protected animal. The symbiont end has no arrowhead.
- Phone: an animal row with links scrolls sideways and does not wrap, so lines never break across rows.
- Tap a strip: zoom the card, as with traits.
- Tail Loss: a link strip of the attacked animal can be picked, like a trait strip.
- Build: `TableView` draws the row and the lane area. After drawing, it measures where the animals and strips are and draws the lines in one SVG layer over the row. It draws again on resize and on every board change. Lanes and line paths are screen-only code in `src/ts/ui`, never rules.
- Playing a pairwise card: tap the card, then the first animal, then the second. For Symbiosis, the first animal is the symbiont.

## Open items

- Animal display: what is shown on an animal, and in what order. Food tokens on the animal (red, blue, yellow) and the "fed" state.
- Attack and defense prompts: how the defender sees the choice (forced Mimicry target, Running, Tail Loss).
- Animations: how much (card to table, food from the bank, an eaten animal).
- Log texts and notification payloads.
- Accessibility: color-blind support. Red, blue and yellow tokens need shapes or labels.
- Sound: none for now.
- Final `game_interface_width.min` value, measured on a real layout.
