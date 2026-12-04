# Evolution: The Origin of Species (Board Game Arena)

Digital version of the board game *Evolution: The Origin of Species* (D. Knorre, S. Machin) for Board Game Arena (BGA).
2 to 8 players. PHP 8.4 server, TypeScript client, SCSS styles. Phone first.

- Specs and design: [docs/README.md](docs/README.md)
- Build plan and slice checklists: [docs/spec/12-implementation-plan.md](docs/spec/12-implementation-plan.md)
- Open rule questions: [docs/spec/open-questions.md](docs/spec/open-questions.md)
- Planned refactors: [docs/spec/refactor-list.md](docs/spec/refactor-list.md)
- To-do after release: [docs/spec/todo-list.md](docs/spec/todo-list.md)
- Coding rules: [docs/CODING_GUIDELINES.md](docs/CODING_GUIDELINES.md)

## Status

Built in vertical slices. Slices 0 to 9 are tagged `slice-0` ... `slice-9`. Slices 10 to 16 have one tag: `layout-and-animations-slices-till-16`.

| Slice | Content | Status |
|---|---|---|
| 0 | Skeleton: state machine, deck, pass only | Done |
| 1 | Animals and food | Done |
| 2 | Fat Tissue | Done |
| 3 | Carnivorous, Poisonous, Scavenger | Done |
| 4 | Target rules: Camouflage, Sharp Vision, Swimming, High Body Weight, Burrowing | Done |
| 5 | Defenses: Running, Tail Loss, Mimicry | Done |
| 6 | Pairwise traits: Communication, Cooperation, Symbiosis | Done |
| 7 | Free feeding actions: Grazing, Piracy, Hibernation | Done |
| 8 | Full base game, zombie mode | Done |
| 9 | Release preparation | Done (Studio checks and alpha request left) |
| 10 to 16 | New UI: persistent table, oval and column layout, flying cards and tokens, dying animals, dealing, attack arrow | Done |

## Layout

| Path | What |
|---|---|
| `modules/php/Domain/` | Game rules in plain PHP. No BGA code. |
| `modules/php/Application/` | Use cases (one per player action or game step) |
| `modules/php/Infrastructure/` | BGA adapters: DB, notifications, stats, texts |
| `modules/php/States/` | BGA state classes: check input, call a use case, pick the next state |
| `modules/php/Game.php` | BGA entry points, setup, debug functions |
| `src/ts/` | Client source (TypeScript). Built into `modules/js/Game.js`. |
| `src/scss/` | Styles source (SCSS). Built into `evolutiontheoriginofspecies.css`. |
| `tests/` | PHPUnit tests, with in-memory fakes for every port |
| `tools/` | Helper scripts (tests, Studio upload and download, stale file cleanup) |
| `docs/` | Specs, rules notes, plans |

Layers: `States -> Application -> Domain <- Infrastructure` ([docs/spec/05-architecture.md](docs/spec/05-architecture.md)).

## Build and test

```
npm install
npm run build          # TypeScript -> modules/js/Game.js, SCSS -> evolutiontheoriginofspecies.css
npm run watch          # rebuild on save
npx tsc --noEmit -p tsconfig.json   # type check only

composer install
./tools/test           # PHPUnit on PHP 8.4
```

## Upload to BGA Studio

Upload the files BGA runs: `modules/` (PHP and the built `modules/js/Game.js`), `evolutiontheoriginofspecies.css`,
the root BGA config files (`gameinfos.jsonc`, `gameoptions.jsonc`, `gamepreferences.jsonc`, `stats.jsonc`, `dbmodel.sql`)
and `img/`.
Not needed on the server: `src/`, `tests/`, `tools/`, `docs/`, `node_modules/`, `vendor/` and the build configs.

- `./tools/bga-push`: build, then upload `modules/` and the CSS (system `sftp`, never deletes; `--dry-run` shows the plan).
- `./tools/bga-pull`: download files from Studio (system `sftp`).
- `./tools/bga-rm`: delete stale files on Studio that are already gone locally.

## Not in git

- Card art (`img/cards/*`, except `img/cards/README.md`).
- The rules PDFs (`docs/rules/`).
