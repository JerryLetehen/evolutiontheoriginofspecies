# 04 - Extensions

An extension adds cards and rules to the base game. Adding one must not need edits to base-game code (Open/Closed).

## What an extension can add

| Capability | Example | Extension point |
|---|---|---|
| New cards | Extra copies, new faces | `CardCatalog` entries |
| New traits | A new defense | `TraitDefinition` + behavior classes |
| Change food bank size | Different dice | `FoodBankRule` |
| New phase or step | An event card step | `PhaseHook` |
| Change scoring | Bonus VP | `ScoreRule` |
| New game option | "Use extension X" | `gameoptions.jsonc` entry |
| New tokens or counters | A new food type | Data model change (see below) |

## How extensions work on BGA

BGA has no special "expansion" type. An extension is a **table option** (`gameoptions.jsonc`) that the table creator picks. All extension code ships inside this one game.

- The option is a dropdown or checkbox, for example `Extensions: Base game | Base + Extension A`.
- BGA guidelines: the default is the base game. Mark extension values `nobeginner: true`. Name the option by its topic (for example "Expansion"), not "Enabled/Disabled".
- A game has only one `major` option. Other options use `additional`.
- Option ids use 100-199. Never change or reuse an id once live.
- The game reads the option at setup (`tableOptions`), builds the active extension list, and saves it in the database.
- Cards of an extension go into the deck only when its option is on. Its art lives in the same `img/cards/<locale>/` folders.
- `displaycondition` and `startcondition` can limit an option by player count or another option.
- Extensions in `alpha` or `beta` stage can be flagged on the option value, so players get a warning while we test.
- Extension stats, texts and events come with the extension (see 08 and 09).

So: **one game, one codebase, one option per extension.** There is no separate BGA game per extension.

## Extension contract

Each extension is a class that implements `Extension`:

```php
interface Extension
{
    public function id(): string;                       // stable, e.g. "base", "ext_a"
    /** @return list<CardDefinition> */
    public function cards(): array;
    /** @return list<TraitDefinition> */
    public function traits(): array;
    /** @return list<RuleModule> */
    public function ruleModules(): array;               // hooks, attack rules, score rules
    public function minPlayers(): int;
    public function maxPlayers(): int;
}
```

- The base game is an extension too: `BaseGame`. This keeps one code path.
- `ExtensionRegistry` holds all known extensions.
- At setup, the game reads the table options and builds the active list. The list is saved to the database so a game in progress never changes.

## Rule modules

A rule module is a small class for one hook. Since refactor R1, a trait groups its data and hooks in one `TraitModule` class (`Domain/Traits/`, docs/spec/05-architecture.md). An extension adds its own trait modules; it does not edit base game ones. Hooks the engine offers:

| Hook interface | When it runs |
|---|---|
| `FoodBankSizeRule` | Food bank roll |
| `PlacementRule` | A trait is played |
| `AttackerRule` | Attacker check |
| `TargetRule` | Target check |
| `DefenseRule` | Defense step. Placed by the `DefenseOrder` configuration (05-architecture.md) |
| `AfterEatRule` | After an animal is eaten |
| `FeedingAction` | Feeding actions (free or closing). Take food is one of them |
| `FoodGateRule` | Can this animal receive this token now? (Symbiosis) |
| `FoodReceivedRule` | Reactions after a token is received (Communication, Cooperation) |
| `FoodNeedRule` | Food need of an animal |
| `ExtinctionRule` | Extinction phase |
| `ScoreRule` | End scoring |
| `PhaseHook` | Before or after a phase |

Rules:

- A module implements only the hooks it needs (Interface Segregation).
- Modules never call each other. They talk through the game context.
- Order: base modules first, then extensions in the order of their ID. Conflicts are an open question per extension.

## Card data

A card definition:

```
id:          stable string (e.g. "base_017")
extension:   extension id
top:         trait id
bottom:      trait id or null
copies:      int
```

Card images come from one sprite sheet per extension. The client reads `top`/`bottom` to draw text and icons.

## Compatibility rules

- Never reuse or renumber a trait id or card id. Games in progress store them.
- A new extension must declare player counts.
- Extension tests live next to the extension (see 06-testing.md).
- Translatable strings use `clienttranslate()`.

## What we need from you

For each planned extension, give us:

1. Name and ID.
2. Card list with copies and text.
3. New rules in plain words.
4. Does it change setup, phases, or scoring?

Until then, only `BaseGame` exists, but the extension seams are built in from day one.
