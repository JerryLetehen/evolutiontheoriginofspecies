# To-do list

Features we want, but not before the first release. Each one gets its own small step later.
Rule questions go to `open-questions.md`, code clean-ups to `refactor-list.md`.

| # | To-do | Notes | Moved from | Status |
|---|---|---|---|---|
| T1 | Analytics subscriber and event list | See `09-analytics.md`. Only if BGA allows storage (open-questions.md, item 23). | Slice 9 | Later |
| T2 | Color-blind support for tokens | Red, blue and fat tokens must differ by shape or mark, not only by color. | Slice 9 | Later |
| T3 | Animations | Slices 10 to 14 are built. Slices 15 (dealing) and 16 (attack arrow) are planned. Tail Loss (a dropped trait) has no flight yet (12-implementation-plan.md). | Slice 9 | Planned |
| T4 | Final `game_interface_width.min` | Today 740. Planned about 540 for phones (11-frontend.md). Set it after slice 11 (layout). | Slice 9 | Later |
| T5 | Redesign of the pairwise link drawing | The owner plans a new design (slice 6). | Slice 6 | Later |
| T6 | Free actions after the closing action | Only if item 35 is decided that way (open-questions.md, item 35). | Slice 7 | Waits for item 35 |
| T7 | Decline a defense ("Use no defense") | Waits for the owner's choice (open-questions.md, item 14). | Slice 8 | Waits for item 14 |
| T8 | Card sprite sheet | One image per language with all 20 card fronts in a 5 x 4 grid; `CardArt` gives a `background-position`. Build it with a Swift script in `tools/` (no install needed). Art is not in git, so the sheet is built on the owner's Mac. BGA's pre-release checklist asks for it (13-release-checklist.md). | Slice 9 | Later |
