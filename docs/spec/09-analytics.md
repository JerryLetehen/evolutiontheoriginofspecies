# 09 - Analytics Events

Goal: record what happens in a game in a clean, stable format, so we can balance cards and see how players play.

## What BGA allows

- BGA gives us **stats** (`stats.jsonc`): numbers per table and per player, shown to players after the game.
- BGA keeps the game log and replay.
- We should not assume that game code can send data to an outside service. Ask BGA before we design any outside sink (open-questions.md, item 23).

So the design has one event stream and several small outputs. Outputs can be added later.

## Design

```
Domain action
   |
   v
DomainEvent  (id and values only, no text)
   |
   v
EventBus  --> NotificationSubscriber  (BGA notify to players)
          --> StatsSubscriber         (BGA stats)
          --> AnalyticsSubscriber     (AnalyticsSink port)
```

- Domain classes only publish events. They do not know about BGA, stats or analytics.
- Every output is a subscriber. A new output is a new subscriber. No change in domain code.
- Events are immutable value objects. They have no localized text.

## Port

```php
interface AnalyticsSink
{
    public function record(AnalyticsEvent $event): void;
}
```

Implementations:

| Class | Job | When |
|---|---|---|
| `NullAnalyticsSink` | Does nothing | Tests, default |
| `EventLogAnalyticsSink` | Writes rows to table `analytics_event` | Studio and live (if BGA allows storage) |
| Others | Outside service | Only after BGA approval |

## Event envelope

Every event has these fields:

| Field | Meaning |
|---|---|
| `schema_version` | Integer. Raise when the shape changes. |
| `event` | Name, snake_case (list below). |
| `seq` | Counter per game, starts at 1. |
| `game_version` | Our game version. |
| `extensions` | List of active extension ids. |
| `player_count` | Number of players. |
| `turn_no` | Turn number. |
| `phase` | Phase name. |
| `player_id` | Acting player, or null. |
| `data` | Event fields. Ids and numbers only. |

No names, no text, no personal data. Hands are not logged unless an event needs the card id.

## Event list (first version)

| Event | Data |
|---|---|
| `game_started` | deck_size, first_player_id (set by BGA) |
| `turn_started` | first_player_id, resting_card_ids |
| `phase_entered` | phase |
| `card_played_as_animal` | card_id, animal_id |
| `card_played_as_trait` | card_id, trait_id, face, animal_ids |
| `player_passed` | phase |
| `food_bank_rolled` | dice, size |
| `food_taken` | animal_id, color, source |
| `fat_stored` / `fat_used` | animal_id, count, auto (true when the game converted it) |
| `attack_started` | attacker_id, attacker_owner_id, target_id, target_owner_id |
| `defense_used` | trait_id, card_id, animal_id, owner_id, attacker_id, result (`escaped`, `failed`, `redirected`, `trait_dropped`), roll, new_target_id, dropped_card_id, dropped_trait_id, blue_gained, fat_gained, blue_lost |
| `animal_eaten` | attacker_id, target_id, blue_gained |
| `pair_trait_played` | player_id, card_id, trait_id, face, animal_a, animal_b, directed |
| `food_shared` | animal_id, owner_id, from_animal_id, trait_id, link_card_id, red, to_fat, food_bank |
| `food_destroyed` | player_id, animal_id, card_id, food_bank |
| `traits_recovered` | player_id, card_ids (traits used in the feeding turn that just ended, today Grazing) |
| `token_stolen` | player_id, pirate_id, card_id, victim_id, victim_owner_id, red, outcome (`food`, `fat`, `lost`) |
| `animal_hibernated` | player_id, animal_id, card_id, turn_no |
| `animal_died` | animal_id, reason (`starved`, `poisoned`, `eaten`) |
| `extinction` | animals (list of owner_id, animal_id, reason). One event for all animals that die at the end of a feeding phase, published after their `animal_died` events. Only for the screen: the client shows the extinction as one action. Not a stats event. |
| `trait_used` | trait_id, animal_id |
| `cards_dealt` | player_id, count |
| `last_turn_started` | deck_count |
| `game_ended` | scores, winner_ids, turns |
| `asset_fallback` | card_id, locale |

Names stay stable. A rename needs a new `schema_version`.

Field notes (moved from code comments, refactor R2):

- Ids that may be missing are `0` (`roll`, `new_target_id`, `dropped_card_id`).
- `food_bank`: the bank size right after the event.
- `to_fat`: the animal was FED, so the token became fat.
- `red` (`food_shared`): a red token from the bank (Communication), else blue (Cooperation). `red` (`token_stolen`): the victim lost a red token, else a blue one.
- `outcome` / `lost`: the animal could not take the token.
- `auto` (`player_passed`, `fat_used`): the game did it, because the player had no other move or left feeding.
- `position` (`card_played_as_animal`): place in the owner's row, 1 = leftmost. Always the last place (no place choice since 2026-12-03).
- `directed` / `animal_a`: for Symbiosis the link goes from `animal_a` (symbiont) to `animal_b`.
- `cards_dealt`: card ids go only to the drawing player; others see the count.
- `discard_count` (final score): the tie breaker.
- `result` values of `defense_used` are analytics data and never change.

## Stats (BGA) from the same events

Defined in `stats.jsonc`. Ids: `animals_played` 10, `traits_played` 11, `animals_eaten` 12, `animals_lost` 13, `food_taken` 14 (player), `turns_played` 20 (table). Ids never change.

`stats.jsonc` entries (player stats unless noted):

| Stat | Source event |
|---|---|
| `animals_played` | `card_played_as_animal` |
| `traits_played` | `card_played_as_trait` |
| `animals_eaten` | `animal_eaten` (as attacker) |
| `animals_lost` | `animal_died` |
| `food_taken` | `food_taken` |
| `turns_played` (table) | `turn_started` |

## Rules for code

- A new feature that changes game state publishes an event. This is part of "done".
- Events never hold translated text.
- Extensions may add events. They must use a prefix: `ext_<id>_...`.
- Tests assert the events a use case publishes (use an in-memory `EventBus`).
- A failing analytics output must never stop the game. Subscribers catch their own errors and log them.

## Privacy

- Only BGA player ids. No names, no chat.
- Do not log hidden hands in public output.
- If an outside service is allowed, add a note about data use to the game description.
