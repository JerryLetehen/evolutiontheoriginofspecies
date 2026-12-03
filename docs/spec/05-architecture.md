# 05 - Architecture

Namespace root: `Bga\Games\EvolutionTheOriginofSpecies` (matches the BGA project name, PSR-4, files under `modules/php/`).

Flows, class model and pseudocode for every phase: `10-design-and-pseudocode.md`.

## Layers

```
States/            thin BGA state classes (input check, call service, return next state)
Application/       use cases: PlayCard, TakeFood, Attack, PassTurn, ...
Domain/            pure PHP rules and entities. No BGA calls.
Extension/         Extension contract, registry, BaseGame
Infrastructure/    BGA adapters: repositories, notifier, dice, options
Game.php           composition root: builds the object graph
```

Dependency direction: `States -> Application -> Domain <- Infrastructure`.
Domain knows only its own interfaces (ports). Infrastructure implements them.

Why: Domain runs in plain PHPUnit with no BGA. This makes rules testable.

## Portability (web and mobile later)

Goal: the game rules can be reused on other platforms without a rewrite.

What runs where:

| Tool | Runs where | Role |
|---|---|---|
| PHP | Server only (BGA now, our own server later) | Single source of truth for rules: `Domain/`, `Application/` |
| TypeScript | Browser, web view, React Native | View, animation, input. Never rules. |
| SCSS | Build time, becomes CSS | Looks only |

Rules for implementers:

1. `Domain/` and `Application/` are pure PHP. No `Bga\GameFramework\*`, no `$_GET`/`$_POST`, no SQL, no `global`. This lets us call them from another entry point (for example an HTTP API).
2. All BGA code lives in `States/`, `Infrastructure/Bga/` and `Game.php`. It is an adapter. A second adapter (own API) must be possible without editing Domain or Application.
3. Use cases take plain input (ids, ints, strings) and return result objects or `DomainEvent` lists. They never read BGA globals.
4. `DomainEvent` is the contract with every client. Events carry ids and numbers only, are serializable to JSON, and have a `schema_version` (`09-analytics.md`). A client must be able to rebuild the board from events and a state snapshot.
5. Client views (`src/ts`) get legal moves from the server (`getArgs()` on BGA). They never compute rules, so no rule is ever copied into TypeScript.
6. Split TS into two parts: `src/ts/core` (no BGA, no DOM: state types, event handlers, view models) and `src/ts/bga` (BGA glue). Only `core` may be reused on web and mobile.
7. SCSS: keep design values (colors, sizes) in variables. Do not tie rules to CSS classes.
8. Game data (cards, traits, copies, dice per player count) is data, not code in the adapter. It is read by `DeckBuilder` and the extensions (`04-extensions.md`).
9. Tests for rules are scenarios as data (`06-testing.md`). Any other implementation must pass the same files.

Not planned: a second copy of the rules in TypeScript (offline play). If it is ever needed, the scenario files from rule 9 must pass on both copies. See `open-questions.md`, item 27.

## Folder layout

```
modules/php/
  Game.php
  States/
  Application/
  Domain/
    Card/          CardDefinition, CardId
    Animal/        Animal, AnimalId, FoodState
    Trait/         TraitDefinition, TraitType (ids), TraitBehaviors/
    Rules/         AttackPipeline, FeedingRules, ExtinctionRules, Scoring
    Event/         DomainEvent classes, EventBus (port), AnalyticsEvent
    Port/          Dice, AnimalRepository, CardRepository, GameContext,
                   AnalyticsSink, CardImageResolver
  Extension/
    Extension.php
    ExtensionRegistry.php
    BaseGame/      BaseGame.php, cards, trait behaviors
  Infrastructure/
    Bga/           BgaDice, BgaAnimalRepository, ...
    Subscribers/   NotificationSubscriber, StatsSubscriber, AnalyticsSubscriber
    Analytics/     NullAnalyticsSink, EventLogAnalyticsSink
    Text/          trait and message texts (clienttranslate), CardImageResolver impl
```

## SOLID mapping

| Principle | How we apply it |
|---|---|
| Single Responsibility | One class per trait behavior. One class per attack check. One use case per player action. State classes do no rules. |
| Open/Closed | New trait or extension = new classes plus one registration line. No edits in `AttackPipeline` or `FeedingRules`. |
| Liskov | Every `TraitBehavior` can replace another in the pipeline. A behavior never throws for a normal case. It returns a result. |
| Interface Segregation | Small hook interfaces (`TargetRule`, `DefenseRule`, `FoodNeedRule`, ...). A trait implements only what it uses. |
| Dependency Inversion | Domain depends on ports (`Dice`, `EventBus`, `AnalyticsSink`, repositories). BGA code implements them. Tests use fakes. |

## Core types

```php
enum Phase: string { case Development; case Feeding; /* ... */ }

final readonly class TraitDefinition
{
    public function __construct(
        public string $id,
        public int $foodModifier,      // also the extra VP; an extension can change scoring with a ScoreRule
        public Placement $placement,   // OWN_ANIMAL | OPPONENT_ANIMAL | OWN_PAIR
        public bool $unique,
    ) {}
}

interface TargetRule      // can this attacker eat this target?
{
    public function allows(Animal $attacker, Animal $target, GameContext $ctx): bool;
}

interface DefenseRule     // reaction when attacked (Domain/Rules/Defense)
{
    public function traitId(): string;
    public function choiceKind(): ChoiceKind;                               // none | animal | trait
    public function choices(Board $board, PendingAttack $attack): array;   // [] = cannot be used now
    public function apply(Board $board, PendingAttack $attack, int $choice): DefenseResult;
}
```

`TraitBehavior` classes (examples): `Camouflage` (TargetRule), `SharpVision` (marker read by `Camouflage`), `Running` (DefenseRule), `Mimicry` (DefenseRule), `TailLoss` (DefenseRule), `Poisonous` (AfterEatRule), `Scavenger` (AfterEatRule), `Parasite` (FoodNeedRule, ScoreRule), `Fat Tissue` (FeedingActionRule).

As built (refactor R1): one class per trait in `Domain/Traits/`, implementing `TraitModule` (`definition()`, `targetRules()`, `foodGateRules()`, `foodShareRules()`, `freeActions(FoodGate)`, `defenseRules(AttackRule, Dice)`). `NoHooks` gives empty lists, so a trait overrides only the hooks it has. Each module holds its id as `<Trait>::ID` (`Symbiosis::ID = 'symbiosis'`). `BaseGame::traitModules()` lists them; `BaseGame::traits()` and every hook list are built from that list, in that order. Hook classes keep their place under `Domain/Rules/` and use the module id: `MimicryDefense`, `RunningDefense`, `TailLossDefense`, `GrazingAction`, `PiracyAction`, `HibernationAction`, `CommunicationShare`, `CooperationShare`, `SymbiosisGate`, `*Target`. Rule code under `Domain/Rules/` and `Domain/Board/` has no raw trait strings (checked by `TraitModulesTest`).

`GameContext` is a read model: animals, bank size, turn, players. It is the only thing rules receive.

Results are value objects (`DefenseResult::survived()`, `::redirected($target)`, `::notHandled()`), not exceptions.

## Attack pipeline

```
AttackPipeline::run(attacker, target)
  1. foreach AttackerRule  -> allowed?
  2. foreach TargetRule    -> allowed?
  3. DefenseRule chain     -> survived | redirected | tail lost | eaten
  4. eat: apply food, move cards to discard
  5. foreach AfterEatRule  -> poisonous, scavenger
```

The pipeline gets its rule lists from the `ExtensionRegistry`. It has no `if (trait == ...)`.

## Defense order (configuration)

Defense traits run in a fixed, configurable order, not in `if` chains.

```
DefenseOrder
  first:     [mimicry]            ordered list, runs first, no choice of order
  anyOrder:  [running, tail_loss] the owner picks the order
```

- It is data in the extension (`ruleModules()`), read by `AttackPipeline`. Changing the order is a data change, not a code change.
- An extension adds its own defenses to either list, or inserts them at a position.
- Every defense that can be used must be used (open-questions.md, item 14). The config says only the order. The rule itself does not know it.
- As built (slice 5): `BaseGame::defenseRules()` and `BaseGame::defenseOrder()`. `AttackResolver` runs them and acts only on the `DefenseResult` outcome (`escaped`, `failed`, `redirected`, `trait_dropped`), never on a trait id. When only one defense is left and it has one legal choice, it is applied without asking. The pending attack is saved in the `attack_context` global.
- Today: Mimicry first. Then Running and Tail Loss in the owner's order (open-questions.md, items 14 and 32).
- A test checks that every `DefenseRule` is listed exactly once.

## Data model (draft)

Use the BGA `Deck` component for cards. Add tables in `dbmodel.sql`.

| Table | Columns | Notes |
|---|---|---|
| `card` (BGA Deck) | `card_id`, `card_type`, `card_type_arg`, `card_location`, `card_location_arg` | Locations: `deck`, `hand`, `animal`, `trait`, `discard`. |
| `animal` | `animal_id` (= its card id), `owner_id`, `position`, `red`, `blue` | `position` keeps display and clockwise order. |
| `animal_trait` | `trait_card_id`, `animal_id`, `trait_id`, `face`, `used`, `last_used_turn`, `fat` | `trait_id` is the chosen face. `fat` is 0 or 1. |
| `trait_link` | `link_id`, `trait_card_id`, `animal_a`, `animal_b`, `trait_id` | `animal_a` is the symbiont for Symbiosis. |
| `active_extension` | `extension_id` | Saved at setup. |
| `analytics_event` | `seq`, `event`, `schema_version`, `turn_no`, `phase`, `player_id`, `data` (JSON) | Only if BGA allows (open-questions.md, item 23). |

Globals (BGA `globals`): `turn_no`, `first_player_id`, `food_bank`, `passed_<player>` flags, `last_turn`, `attack_context`.

`attack_context` holds the attacker, target and pending defenses while `AttackResponse` is active.

## Events, notifications and analytics

The domain does not call a notifier. It publishes `DomainEvent` objects to an `EventBus`. Subscribers turn each event into output:

```
Domain -> EventBus -> NotificationSubscriber (BGA notify)
                   -> StatsSubscriber        (BGA stats)
                   -> AnalyticsSubscriber    (AnalyticsSink)
```

- One event, many outputs. A new output is a new subscriber.
- Events carry ids and numbers. No text. This keeps the domain free of localization.
- Details: `09-analytics.md`.

Notifications: one per visible change. Names are verbs in the past: `animalPlayed`, `traitPlayed`, `foodRolled`, `foodTaken`, `animalEaten`, `animalDied`, `cardsDealt`, `scoreCounted`.

Private data (hand) goes only to its owner via private notifications.

## Localization

- Text is created at the edge only: `NotificationSubscriber`, state classes, TS client.
- All text uses `clienttranslate()` / `_()` with placeholders.
- Card faces are picked by `CardImageResolver` from `img/cards/<locale>/<card id>.png`, with fallback to `en`.
- Details: `08-localization.md`.

## Deck and player count

- `DeckBuilder` reads card data from all active extensions, multiplies `copies`, and doubles the set for 5-8 players (07-cards.md).
- `FoodBankSizeRule` reads the dice and bonus per player count from data (02-game-loop.md).
- Both are data driven, so an extension can replace them.

## Client (TypeScript)

- Source in `src/ts`, SCSS in `src/scss`. Built files go to `modules/js/Game.js` and the CSS file. Both source and build are committed (BGA guideline).
- One class per state under `src/ts/States`.
- Reusable part in `src/ts/core`, BGA glue in `src/ts/bga` (see Portability).
- The client never decides rules. It draws what `getArgs()` says is legal.

## Code notes (moved from comments, refactor R2)

Code has no explanation comments. It keeps PHPDoc type tags and `@see docs/spec/...` links. The reasons below are not visible in the code, so they live here.

- `getAllDatas()` / `BoardSnapshot`: never send hidden information (other hands, deck order, animal card fronts). The client rebuilds its view from the snapshot plus the notifications, so the snapshot stays in step with the event payloads. `src/ts/types.d.ts` mirrors `getAllDatas()`, `BoardSnapshot`, the notification args and the state args.
- `AttackFlow`: each step is saved before its event is published, because subscribers read the saved board.
- `BgaBoardRepository`: the only class that knows the table and global names. Every value written to SQL is an int; trait and face ids come from our own catalog, never from user text. The `animal` table is small, so it is rewritten, not diffed. BGA runs each action in one transaction, so a failure rolls it back.
- `BgaDice` uses the framework random function, so Studio can replay a game with the same rolls.
- `BgaScoreBoard` writes a score only when it changed, so there is no extra notification.
- `CardCatalog::BLANK`: the old filler card. Never dealt since slice 8; kept so older Studio tables and test fakes still load.
- `TraitNames` (PHP) and `src/ts/ui/TraitNames.ts`: one literal `clienttranslate()` / `_()` per name, so the translation tool finds them. Same for `UserMessages`.
- Debug functions (Studio Debug button): `debug_goToState`, `debug_drainDeck` (removed cards go to a location no rule reads; returns text, not an exception, so nothing rolls back), `debug_giveCard`, `debug_checkLongCardId` (the Deck component keeps our longest card id, 32 characters).
- Python tools keep their module docstring: it is the usage text. `tools/bga-pull` starts each `get` with `-`, so one missing path does not stop the batch.

## Config files

| File | Content |
|---|---|
| `gameinfos.jsonc` | Players 2-8. Game languages (see 08-localization.md). |
| `gameoptions.jsonc` | One option for extensions (see 04-extensions.md). |
| `stats.jsonc` | `animals_played`, `traits_played`, `animals_eaten`, `animals_lost`, `food_taken`, `turns_played` (see 09-analytics.md). |
| `dbmodel.sql` | Tables above. |
