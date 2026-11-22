---
inclusion: always
---

# Evolution (BGA) project rules

- This is a Board Game Arena game: *Evolution: The Origin of Species*.
- Specs live in `docs/spec/`. Read the matching file before changing game behavior. Do not guess a rule. If a rule is unclear, add it to `docs/spec/open-questions.md` and ask.
- Follow `docs/CODING_GUIDELINES.md`: SOLID, PSR-12, strict types, BGA code guidelines.
- Layers: `States -> Application -> Domain <- Infrastructure`. Domain code must not use BGA classes.
- New trait or extension: add classes and register them. Do not add trait-specific `if` branches to shared code.
- No player-visible text in domain code. Use `clienttranslate()` / `_()` at the edge only (`docs/spec/08-localization.md`).
- Every state change publishes a `DomainEvent` (`docs/spec/09-analytics.md`). Do not call BGA notify or stats from the domain.
- Portability: rules live only in pure PHP `Domain/` and `Application/`. BGA code is an adapter. Never copy rules into TypeScript. Keep `src/ts/core` free of BGA and DOM. Write rule tests as JSON scenarios (`docs/spec/05-architecture.md`, Portability).
- Card ids, trait ids, event names and option ids never change once used.
- Before using a BGA framework call, check the `bga-studio` skill and `_ide_helper.php` / `bga-framework.d.ts`.
- Update the spec in the same change as the code.

#[[file:docs/README.md]]
