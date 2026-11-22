# Card art (private)

The card pictures are not in git. They belong to the game's authors, and we publish them only after the authors approve.

The files live on the developer's disk and go to BGA Studio over SFTP. `.gitignore` hides them from git. The SFTP extension does not read `.gitignore`.

Expected files: see `docs/spec/07-cards.md`.

```
img/cards/
  card_back.png
  en/<card id>.png
```

If you clone this repo, ask the owner for the art and copy it here.
