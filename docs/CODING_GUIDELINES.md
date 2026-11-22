# Coding Guidelines

Applies to all code in this repo. Sources: PSR-1, PSR-4, PSR-12, and the BGA Studio code guidelines (see the `bga-studio` skill, `framework-documentation__guidelines__code.md`).

## BGA rules (must follow)

- All code, names and comments are in English.
- PSR-4 namespaces: `Bga\Games\evolutiontheoriginofspecies\<Folder>`. Folder = namespace. No `require`.
- Every PHP file starts with `<?php` and `declare(strict_types=1);`.
- Do not use undocumented framework functions.
- Do not override framework functions. Write a wrapper with a different name.
- Do not use `@` to hide errors.
- No `.action.php`, no `.tpl`, no `view.php`. Use state classes and auto-wiring.
- Every `act*` method checks all input. Throw `\BgaUserException` for player mistakes. Use `clienttranslate()` for the message.
- Game name and option names are Capitalized.
- Client: commit both the source (`src/`) and the built, non-minified JS and CSS.
- Check names and signatures in `_ide_helper.php` and `bga-framework.d.ts` before using a framework call.

## PHP style

- PSR-12 formatting: 4 spaces, `{` on the next line for classes and methods, one class per file.
- Use the modern PHP that the BGA Studio server runs. Check the version before using new syntax.
- Type everything: parameters, return types, properties. Avoid `mixed`.
- Prefer `final` classes. Prefer `readonly` value objects and constructor promotion.
- Use `enum` for closed sets (phase, placement). Use string ids for traits and cards so extensions can add more.
- No static state, no global state, no singletons. Pass dependencies in the constructor.
- No `new` for services inside domain code. Build the graph in `Game.php`.
- Guard clauses over deep nesting. Methods stay short: aim for under 20 lines.
- Names say what a thing is. Methods are verbs. Booleans read like a question: `isFed()`, `canAttack()`.
- Comments explain why, not what. Add a docblock only when the type system cannot say it (for example `@return list<Animal>`).
- No magic numbers. Name them as constants (`EATEN_REWARD = 2`).
- Throw exceptions only for broken rules or bugs. Return result objects for normal outcomes.
- Strings shown to players go through `clienttranslate()` (PHP) or `_()` (TS). Never concatenate translated text. Use placeholders. See `spec/08-localization.md`.
- Domain and application code never create player text. Events and results carry ids and values.
- Every change in game state publishes a `DomainEvent`. Never call BGA notify or stats from the domain. See `spec/09-analytics.md`.
- Card ids, trait ids, event names and option ids are stable. Never rename or reuse them.
- Card art path comes from `CardImageResolver`. No hard-coded image paths.

## SOLID checklist

Before you open a pull request, answer yes to all:

- **S**: Does each class have one reason to change?
- **O**: Can I add a trait or extension without editing existing rule classes?
- **L**: Can any implementation of an interface replace another without surprises?
- **I**: Does each class depend only on the small interface it needs?
- **D**: Does the domain depend on interfaces, not on BGA classes?

## Architecture rules

- Layer direction: `States -> Application -> Domain <- Infrastructure` (see `spec/05-architecture.md`).
- `Domain/` must not import `Bga\GameFramework\*` or touch the database.
- State classes contain no game rules.
- Portability (`spec/05-architecture.md`): rules exist only in PHP `Domain/` and `Application/`. They take plain input and never read BGA globals, request data or the database. Never copy a rule into TypeScript.
- TS: `src/ts/core` has no BGA and no DOM imports. BGA glue goes in `src/ts/bga`.
- Domain events must be JSON-serializable, with ids and numbers only.
- No `if ($traitId === 'x')` branches in shared rule code. Put the behavior in the trait's class.
- Every new trait: one behavior class, one registration, one test class.

## Tests

- Domain code needs unit tests. See `spec/06-testing.md`.
- Dice and shuffling go through ports so tests are exact.
- Bug fix = failing test first.

## Git

- Small commits with a clear message, in the project style, for example `Add Camouflage trait rule`.
- Do not commit secrets. `.vscode/sftp.json` stays ignored.
- Do not edit generated or built files by hand. Edit the source and rebuild.

## Review checklist

1. Spec updated if behavior changed.
2. `open-questions.md` updated if a rule was unclear.
3. Tests added or changed.
4. No framework override, no undocumented call, no `@`.
5. Names and comments in English.
