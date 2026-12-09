# 07 - Cards and Deck

Source: owner message of 2026-11-21, card images (`img/cards/en/`, complete as of 2026-11-23), rules PDF.

## Deck size

| Players | Deck |
|---|---|
| 2-4 | 1 set = 84 cards |
| 5-8 | 2 sets = 168 cards (every card twice) |

This matches the rules PDF. Decided by the owner (see open-questions.md, item 19).

### Half deck (2 players only)

Table option 101 "Deck size" (`gameoptions.jsonc`): Full deck (default) or Half deck. Shown only at 2 players. Half deck divides every copy count by 2: 42 cards, each card 2 times, and Swimming, Parasite, Cooperation and High Body Weight 4 times. Owner request 2026-12-09, not in the rules PDF (open-questions.md, item 57). `DeckBuilder::build($players, $halfDeck)` and `DeckSize::forPlayers($players, $halfDeck)` do it; the domain refuses a half deck for other player counts.

## Card list (one set)

A card has a top trait. Some also have a bottom trait. Card id = `<top>__<bottom>`, or just `<top>`.

| Card id | Top | Bottom | Copies | Art file in `img/cards/en/` |
|---|---|---|---|---|
| `camouflage__fat_tissue` | Camouflage | Fat Tissue | 4 | yes |
| `burrowing__fat_tissue` | Burrowing | Fat Tissue | 4 | yes |
| `sharp_vision__fat_tissue` | Sharp Vision | Fat Tissue | 4 | yes |
| `symbiosis` | Symbiosis | - | 4 | yes |
| `piracy` | Piracy | - | 4 | yes |
| `grazing__fat_tissue` | Grazing | Fat Tissue | 4 | yes |
| `tail_loss` | Tail Loss | - | 4 | yes |
| `hibernation_ability__carnivorous` | Hibernation Ability | Carnivorous | 4 | yes |
| `poisonous__carnivorous` | Poisonous | Carnivorous | 4 | yes |
| `communication__carnivorous` | Communication | Carnivorous | 4 | yes |
| `scavenger` | Scavenger | - | 4 | yes |
| `running` | Running | - | 4 | yes |
| `mimicry` | Mimicry | - | 4 | yes |
| `swimming` | Swimming | - | 8 | yes |
| `parasite__fat_tissue` | Parasite | Fat Tissue | 4 | yes |
| `parasite__carnivorous` | Parasite | Carnivorous | 4 | yes |
| `cooperation__fat_tissue` | Cooperation | Fat Tissue | 4 | yes |
| `cooperation__carnivorous` | Cooperation | Carnivorous | 4 | yes |
| `high_body_weight__fat_tissue` | High Body Weight | Fat Tissue | 4 | yes |
| `high_body_weight__carnivorous` | High Body Weight | Carnivorous | 4 | yes |
| | | **Total** | **84** | |

Check: 13 cards x 4 = 52, Swimming 8, Parasite 8, Cooperation 8, High Body Weight 8. 52 + 8 + 8 + 8 + 8 = 84.

By bottom trait: Fat Tissue 7 designs x 4 = 28 cards. Carnivorous 6 designs x 4 = 24 cards. No bottom trait: 6 designs x 4 + Swimming 8 = 32 cards. 28 + 24 + 32 = 84.

Notes:

- "Camouflage" and "Grazing" have a Fat Tissue bottom. Confirmed by the owner from the physical cards (item 20).
- All 20 card faces are in `img/cards/en/` (checked 2026-11-23): file names match the text and the bottom color on each card.
- Burrowing is "Burrowing" on the card, with a Fat Tissue bottom and no food modifier.
- The card back is `img/cards/card_back.png`. It has no text, so all languages share it. If a language ever needs its own back, put `card_back.png` in that locale folder. The resolver checks the locale folder first, then `img/cards/`.

## Files

```
img/cards/
  card_back.png                 Shared card back, same for all languages
  en/                           English card faces (text is part of the picture)
    <card id>.png
  <locale>/                     Other languages later, same file names
```

- File name = card id + `.png`.
- A missing file in another locale falls back to `en` (see 08-localization.md).
- Card ids never change once a game is live.

## Card data

One data file per extension lists cards: id, top, bottom, copies. The deck builder multiplies copies by the set count (1 or 2).

```
id:       "swimming"
top:      "swimming"
bottom:   null
copies:   8
```

Code reads this data. It has no card ids in `if` statements.
