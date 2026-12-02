# 08 - Localization

Goal: every text and every card face can exist in many languages. Adding a language must not need rule code changes.

## Rules

1. Domain code never builds text. Events and results carry ids and values only.
2. All player-visible text goes through BGA translation:
   - PHP: `clienttranslate('...')`.
   - JS/TS: `_('...')`.
3. Never join translated pieces. Use placeholders: `clienttranslate('${player_name} eats ${animal}')` with `args`.
4. Every string is a full sentence or label. No string depends on word order of another.
5. Use translator-friendly names for placeholders. Add a comment for the translator when the meaning is not clear (`/* translators: ... */`).
6. Numbers and plurals: use separate full strings per case if the language needs it. Do not build plurals by adding "s".
7. No text in code that is not in English. Code, comments and string keys are English.

## Where text lives

| Text | Place |
|---|---|
| Trait names and descriptions | `Texts` class per extension, one `clienttranslate()` call per string |
| State descriptions (status bar) | In the state class (`description`, `descriptionMyTurn`) |
| Game log lines | `notify` messages with `args` |
| Buttons and prompts | TS client with `_()` |
| Option and stat names | `gameoptions.jsonc`, `stats.jsonc` (BGA marks these for translation) |
| Card face pictures | `img/cards/<locale>/` |

Each extension owns its own `Texts` class. gettext must see the literal string, so keys are not built at runtime.

## Card faces

Today the art has the text inside the picture (English). We support two ways. Both use the same card ids.

| Way | How | Good | Bad |
|---|---|---|---|
| A. One picture per language | `img/cards/<locale>/<card id>.png` | Artists keep full control | One full set per language. More files. |
| B. Art without text, text drawn by HTML | One art file, name and rules shown as translated text | One art set, any language, easy fixes | Needs new art without text and card layout in CSS |

Decision: **start with A**. Keep the code behind `CardFaceRenderer`, so we can add B later without changing callers.

```
interface CardImageResolver
{
    public function pathFor(CardId $card, string $locale): string; // falls back to "en"
}
```

Rules:

- The file name is the card id. A new language copies the file names of `en/`.
- Files with no text are shared: `img/cards/card_back.png`. The resolver checks `img/cards/<locale>/`, then `img/cards/en/`, then `img/cards/`.
- Missing file in a language: use `en`, and log it for the analytics event `asset_fallback`.
- Check the file list of each language in a test (all ids from the card data must exist in `en/`).
- For speed, we can pack each language into one sprite sheet at build time. The resolver hides that.

As built (slice 9): `Infrastructure/Text/CardArtLocale` lists the locales whose folder holds every card (today `en`) and picks one, else `en`. `getAllDatas` sends it as `cardArtLocale`; the client `CardArt` builds `img/cards/<locale>/<card id>.png`. Because a locale is listed only when complete (`LocalizationTest` checks the files), there is no per-card fallback at run time. `LocalizationTest` also checks that `clienttranslate()` and `_()` get literal strings, that rules code has no text, that the client HTML has no bare text, and that every trait has a name in PHP and TS.

## Choosing the language

- BGA has a "language dependent games" API. It sets a game language per table. `getGameLanguage()` exists in `_ide_helper.php` and `bga-framework.d.ts`. It returns an index defined in `gameinfos`. Before we use it, read the live page "Language dependent games API" and record the exact settings here.
- The text language of the interface follows each player's own BGA language (BGA does this for strings).
- The card face language follows the table language when the game has one. Otherwise it follows the player's own language.

## Open points

- Which languages first? (open-questions.md, item 22)
- Who translates the card faces and the strings?
- Do the rules PDF and first-turn PDF also need translations in `docs/rules/`?
