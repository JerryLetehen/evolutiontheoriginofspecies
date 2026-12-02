# 13 - Release checklist (alpha)

Our status against BGA's [Pre-release checklist](https://en.doc.boardgamearena.com/Pre-release_checklist)
(read 2026-12-02; items are paraphrased). "Code" items are checked in the repo. "Studio" items need the owner
in Studio or in the Game Metadata Manager.

Status: **Done**, **Owner** (only the owner can do it), **To do**, **Open** (waits for a decision).

## License and metadata

| Item | Where | Status |
|---|---|---|
| BGA has a license for the game | Owner, with BGA | Owner (the owner has the authors' permission; BGA needs it too) |
| `gameinfos.jsonc` is correct: publisher, BGG ids, players, duration, tie breaker | Code | Done for publisher (Rightgames RBG SIA, BGG 17748). Duration is still a guess (45 min); BGA adjusts it from beta on |
| 3D box art with a transparent background, publisher icon | Game Metadata Manager | Owner |
| Game page images in the Game Metadata Manager | Game Metadata Manager | Owner |
| No unused images in `img/` | Code | Done (card art, back, README only; remove `.DS_Store` files before upload) |
| Cards packed in a sprite sheet | Code | Later: todo-list.md, T8 (today one PNG per card, 20 files, 1.3 MB; note it as an exception in the alpha request if still open) |
| Each image under 4 MB, total under 15 MB | Code | Done (1.4 MB total) |
| Fonts and sounds in their folders | Code | Done (none used) |

## Server side

| Item | Where | Status |
|---|---|---|
| `giveExtraTime()` when a player gets the turn | Code | Done (after card plays, closing feeding moves and defenses; free actions keep the same player) |
| Game progression (`getGameProgression`) | Code | Done (share of the deck used) |
| Zombie mode in every active state | Code | Done (level 2, `ZombieMoves`; AttackResponse, ShareFood) |
| Meaningful statistics | Code | Done (turns, animals played, traits played, animals eaten, animals lost, food taken) |
| Meaningful log messages, not too many | Code | Done (one line per event) |
| Tie break in the aux score, described in metadata | Code | Done (discard pile count, `tie_breaker_description`) |
| No transactions, no schema changes or TRUNCATE during play | Code | Done (checked: none in `modules/php`) |
| DB schema good enough for expansions | Code | Done (`active_extension` table, trait ids are strings) |

## Client side and interface

| Item | Where | Status |
|---|---|---|
| `performAction` only from player clicks | Code | Done (only in `Game.send()`, called from click handlers) |
| BGA UI guidelines | Studio | Owner (review) |
| English messages: punctuation, capitals, present tense, gender neutral | Code | Done (log lines are present tense, "an animal of ${player_name}") |
| Game zone centered if it does not fill the width | Studio | Owner (check) |
| Sharp art when the browser zooms | Studio | Owner (check; art is 726 x 1063, scaled with `background-size`) |
| Tooltips on graphics that need them | Code | Done (tokens, fat, poison, trait names) |
| Strings ready for translation | Code | Done (`LocalizationTest` scans PHP and TS) |
| CSS class prefix | Code | Done (`evo-`) |
| Readable in dark mode | Studio | Owner (check) |

## Special testing (Studio)

| Item | Status |
|---|---|
| "Use minified JS" and "Use minified CSS", then play | Owner |
| Spectator view: all public info, no hands | Owner |
| In-game replay from a log line | Owner |
| Full replay of a finished game | Owner |
| Chrome and Firefox (also Edge, Safari) | Owner |
| Phone (or Chrome's small-screen mode) | Owner |
| Realtime mode: nobody runs out of time | Owner |
| Waiting screen at game start | Owner |

## Cleanup

| Item | Where | Status |
|---|---|---|
| No `console.log` in the client | Code | Done (only commented-out loggers) |
| No debug logging in PHP | Code | Done (debug_* functions only send debug messages when called) |
| Copyright headers have the author's name | Code | Done (`Game.php`, `Game.scss`: Ruslan Dudnikov; add an email if wanted) |
| No unneeded files in the main folder | Code | Done (`docs/`, `tools/`, `tests/` are not uploaded, see README) |
| TypeScript and SCSS in `src/`, not in `modules/` | Code | Done |

## Static analysis and release (Studio)

| Item | Status |
|---|---|
| "Dry run build" in the control panel | Owner |
| Project name is the game's formal name | Owner (today `evolutiontheoriginofspecies`) |
| Build a release version, check the log | Owner |
| Request ALPHA status; reply to the email (prod user name, license, exceptions) | Owner |
