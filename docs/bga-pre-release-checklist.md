# BGA Pre-release Checklist (source copy)

Source: [BGA Pre-release checklist](https://en.doc.boardgamearena.com/Pre-release_checklist). Content was rephrased for compliance with licensing restrictions. Our own status per item lives in `spec/13-release-checklist.md`.

## Move from Dev to Alpha

### License
- [ ] BGA has a license for the game. Needed even for alpha. You can check the other items while waiting, but the move is blocked until the license is cleared.

### Metadata and game assets
- [ ] `gameinfos` is correct and up to date.
- [ ] Game box image is the 3D box (if available). Publisher icon is correct. Space around the box is transparent, not white.
- [ ] Requested images are added in the Game Metadata Manager.
- [ ] No unused images left in `img/`.
- [ ] Many small images (cards) are packed into sprites.
- [ ] Each image is at most 4 MB.
- [ ] Total size is at most 15 MB. Use compression, and indexed palette instead of RGB. If more is justified (expansions), say so in the alpha request.
- [ ] Extra fonts are freeware, placed in `fonts/`, with a `.txt` license file next to them.
- [ ] Sounds are in `sounds/`.

### Server side
- [ ] `giveExtraTime()` is called when a turn passes to a player.
- [ ] Game progression is implemented (`getGameProgression()`).
- [ ] Zombie turn is implemented (zombie functions in State classes). See the BGA "Zombie mode" page.
- [ ] Meaningful statistics are defined and filled (total points, points per source, and so on).
- [ ] Notification messages are meaningful, but not too many. More log entries slow loading.
- [ ] Tiebreaking uses the aux score field. Tiebreaker text is updated in metadata.
- [ ] DB: no manual transaction handling. No schema changes or `TRUNCATE` (implicit commit) during normal play.
- [ ] DB schema is enough to finish the game and fits possible expansions. Changing it after release, even in alpha, is very hard.

### Client side
- [ ] `ajaxcall` / `bgaPerformAction` run only on player actions. Never start them from code. Otherwise: race conditions, deadlocks, broken replays and tutorials.
- [ ] Exception: a no-op move on a timeout (single choice, hidden on purpose). The timeout must cancel itself if the state changes automatically (for example in replay).

### User interface
- [ ] Review the BGA UI design guidelines (`BGA_Studio_Guidelines`).
- [ ] English messages: correct punctuation and capitalization, present tense in notifications (not past), gender neutral. See the Translations page.
- [ ] Game elements are centered if they do not fill the horizontal space.
- [ ] Elements are not blurry or pixelated under browser zoom. Use higher-resolution images with `background-size`.
- [ ] Non-obvious graphic elements have tooltips.
- [ ] All strings in source are ready for translation. Test on Studio (Translations, "Testing translations on Studio").
- [ ] All CSS classes have a game prefix (for example a trigram: `vla_selected`, not `selected`).
- [ ] Optional: ask on the developers forum for design advice and third-party testing.
- [ ] Game is readable in dark mode. See "Dark mode support".

### Special testing
- [ ] Click "Use minified JS" and "Use minified CSS" on the game management page (commit in Studio first). Then test. This prevents a game stuck on "Connecting to game" in alpha.
- [ ] Test as spectator (red arrow next to "Test spectator" under player panels). Spectator sees all public info and no private info. All players 0 to 9 must be in the players group.
- [ ] Test in-game replay from last move (click log items).
- [ ] After a finished game, "Replay game" on the table page plays from start to end without errors.
- [ ] Works in Chrome and Firefox. Edge and Safari strongly recommended.
- [ ] Works on mobile. If no device, use Chrome's small-screen mode.
- [ ] Test in realtime mode. Default times usually run out unless `giveExtraTime($active_player_id)` is called before each turn.
- [ ] Test the waiting screen, or game start can fail. See "Practical_debugging#Debugging_an_issue_with_the_waiting_screen".

### Cleanup
- [ ] Remove unneeded `console.log` and other tracing from JS. The minimizer removes it, but not `console.error`.
- [ ] Remove unneeded debug logging from PHP.
- [ ] Copyright headers in all source files carry your name.
- [ ] Remove unneeded files from the main folder (can move some to `misc/`).
- [ ] With TypeScript and SCSS: sources go in `src/`, not `modules/`. Only compiled files are deployed to prod.

### Static analysis
- [ ] Control panel, your project, "Dry run build": automated checks.
- [ ] "Check project" button: opens like a game table, type the project name and Start. May be obsolete.

### Finally move to Alpha
- [ ] Project has the correct formal game name (for example `agricola`, not `myagricolaproject`).
  - If not: copy the project to a new one with exactly that name (no prefix or suffix), if the name is free.
  - If the name is taken: continue anyway. After the alpha request, reply to the automatic email with the correct name. Admins will overwrite the other project.
- [ ] Build a release on the "manage game" page ("Build a new release version"). Check the build log. A new version should appear under "Versions available for production".
- [ ] Be sure you are ready, then click **Request ALPHA status** above the built version. You cannot deploy from "manage game" until admins do the first alpha deploy. The click files a ticket and you get a confirmation email.
- [ ] Private alpha is possible. You then invite people by hand instead of showing the game to all BGA reviewers.
- [ ] Reply to the confirmation email with:
  - [ ] Final project name, or need to rename.
  - [ ] Your production BGA user name (to link as game admin in prod).
  - [ ] For private alpha: BGA user names of other admins (usually publisher or designer).
  - [ ] License and/or alpha approval email from the publisher.
  - [ ] Explanations for any exceptions to this list (asset size, custom fonts, and so on).
- [ ] Wait. Admins email next steps when they publish to alpha. If nothing after 2+ weeks, ping them.

## Move from Alpha to Beta

- [ ] Publisher approves the implementation (unless public domain).
- [ ] Recommended, not required: at least 10 approvals from reviewers with rank above 3.5, and few open bugs.
- [ ] If the game is well received (preferably rating 4.5 or higher) and nothing is pending, admins may pass it without 10 approvals.
- [ ] Click **Request BETA status** above your latest build. This files a ticket and you get a confirmation email to reply to.
