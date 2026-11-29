# Refactor list

Code changes that make the code better without changing any rule. Each one is its own small step,
on its own branch, never mixed with a slice. All tests must pass before and after, with no test change
except imports and names.

| # | Refactor | Why | When | Status |
|---|---|---|---|---|
| R1 | One class per trait (`TraitModule`) | See below. | After slice 6 passes | Planned |

## R1: One class per trait (`TraitModule`)

Added 2026-11-30 (owner).

**Today.** A trait is a string id (`'symbiosis'`). Its data is a `TraitDefinition` in `BaseGame::traits()`.
Its behavior is spread over hook classes (`SymbiosisTarget`, `SymbiosisGate`, `CooperationShare`, `Running`, ...),
listed in separate `BaseGame` lists (`targetRules()`, `defenseRules()`, `foodGateRules()`, `foodShareRules()`).
The same id string is typed in many places: `'symbiosis'` in two classes, `'burrowing'` as a raw literal,
`CARNIVOROUS` in `AttackRule`, `POISONOUS` and `SCAVENGER` in `Predation`, `FAT_TISSUE` in `Animal`.
A typo means a rule silently never fires.

**Goal.** One class per trait holds its data and all its hooks:

```
interface TraitModule
{
    public function definition(): TraitDefinition;   // id, food modifier, placement, unique, excludes, directed
    /** @return list<TargetRule> */
    public function targetRules(): array;            // [] if none
    /** @return list<DefenseRule> */
    public function defenseRules(): array;
    /** @return list<FoodGateRule> */
    public function foodGateRules(): array;
    /** @return list<FoodShareRule> */
    public function foodShareRules(): array;
}

final class Symbiosis implements TraitModule
{
    public const ID = 'symbiosis';
    // definition(): OwnPair, not unique, directed
    // targetRules(): [new SymbiosisTarget()]
    // foodGateRules(): [new SymbiosisGate()]
}
```

- `BaseGame` lists the trait modules. The rule lists (`targetRules()`, ...) are built from them.
- Every place that names a trait uses `<Trait>::ID`. No raw trait strings outside the module.
- The id stays a string: it is stored in the DB, card ids, events and the client, and extensions add new ids.
  No data change, no DB migration.
- Defense order stays data (`DefenseOrder`), not inside the modules.
- An extension adds its own modules (docs/spec/04-extensions.md).
- Hooks that need run-time services (Running needs `Dice`, Mimicry needs `AttackRule`) get them when the
  module is built in `BaseGame` / `Services`.

**Done when.** About 20 small trait classes. A test checks that every enabled trait id has a module, and that
no rule class outside `Traits/` uses a trait string literal. All existing tests pass unchanged.
