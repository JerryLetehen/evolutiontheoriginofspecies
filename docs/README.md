# Evolution: The Origin of Species (BGA) - Docs

Digital version of the board game *Evolution: The Origin of Species* (D. Knorre, S. Machin) for Board Game Arena.

## Read in this order

| # | File | What it answers |
|---|---|---|
| 1 | [spec/01-overview.md](spec/01-overview.md) | What the game is, terms, setup, win condition |
| 2 | [spec/02-game-loop.md](spec/02-game-loop.md) | Turn phases, state machine, pass rules |
| 3 | [spec/03-traits.md](spec/03-traits.md) | Every trait: timing, effect, edge cases |
| 4 | [spec/04-extensions.md](spec/04-extensions.md) | How extensions add cards and rules |
| 5 | [spec/05-architecture.md](spec/05-architecture.md) | PHP layers, SOLID mapping, data model |
| 6 | [spec/06-testing.md](spec/06-testing.md) | Test plan, first-turn acceptance scenario |
| 7 | [spec/07-cards.md](spec/07-cards.md) | Deck list, copies, card ids, art files |
| 8 | [spec/08-localization.md](spec/08-localization.md) | Texts and card faces per language |
| 9 | [spec/09-analytics.md](spec/09-analytics.md) | Domain events, stats, analytics sink |
| 10 | [spec/10-design-and-pseudocode.md](spec/10-design-and-pseudocode.md) | Flows, class model, pseudocode, build order |
| 11 | [spec/11-frontend.md](spec/11-frontend.md) | Screen layout, input, phone rules |
| 12 | [spec/12-implementation-plan.md](spec/12-implementation-plan.md) | Build in slices, one trait at a time |
| 13 | [spec/open-questions.md](spec/open-questions.md) | Decisions we still owe |
| 13a | [spec/13-release-checklist.md](spec/13-release-checklist.md) | BGA pre-release checklist and our status |
| 13b | [spec/refactor-list.md](spec/refactor-list.md) | Planned refactors (no rule changes) |
| 13c | [spec/todo-list.md](spec/todo-list.md) | Features for after the first release |
| 14 | [CODING_GUIDELINES.md](CODING_GUIDELINES.md) | PHP and SOLID rules for all code |

## Tools

- `tools/test`: runs the PHP tests on PHP 8.4.
- `tools/bga-rm`: deletes stale files on the Studio server. Only files that are already gone from the project, and only after you type yes.
- `tools/bga-pull`: downloads files from the Studio server with the system `sftp` (the VS Code SFTP extension fails to download on newer Node: "isDate is not a function"). Run `./tools/bga-pull --help`. Download only, never uploads or deletes.

## Sources

- Rules: `docs/rules/rules_evo_eng.pdf`
- Example turn: `docs/rules/how_to_make_first_turn.pdf`
- Card art and text: `img/cards/en/` (16 card faces named by card id), and the shared `img/cards/card_back.png`
- Deck list and copies: `docs/spec/07-cards.md` (from the owner, 2026-11-21)
- BGA framework: offline copy in the `bga-studio` skill. Also `_ide_helper.php` and `bga-framework.d.ts` in the repo root.

## Rule of precedence

1. A decision in `open-questions.md` marked **Decided** wins.
2. Then the card text.
3. Then the rules PDF.
4. Then the first-turn PDF.

If two sources disagree, add the case to `open-questions.md`. Do not guess in code.

## Status

Slices 0 to 9 are done (skeleton, animals and food, Fat Tissue, Carnivorous, target rules, defenses, pairwise traits, free feeding actions, full base game, release preparation). Slices 10 to 16 are done too (new UI: persistent table, oval and column layout, flying cards and tokens, dying animals, dealing, attack arrow), on the branch `frontend-new-ui`. Next: the Studio checks and the alpha request (spec/13-release-checklist.md), refactor list (spec/refactor-list.md; R1 and R2 are done), and the to-do list (spec/todo-list.md).
