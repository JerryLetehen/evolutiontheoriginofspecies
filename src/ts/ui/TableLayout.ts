// Distances and cuts of the cards under and around the animals. Change a number, then run `npm run build:ts`.
// They are given to the stylesheet as CSS variables (`applyTableLayout`), and used by the line drawing.
// @see docs/spec/11-frontend.md ("Table details")

export const TABLE_LAYOUT = {
    // Size of all table cards on a desktop screen, as a multiple of the base width (168 px).
    // 0.85 fits 3 players (3 animals, 4 traits, 2 pairwise rows each) on 1920 x 1080 without a scroll.
    cardScale: 0.85,

    // A trait card lies under its animal. This much of it shows from the top, as a share of the card height
    // (0.2 = the top fifth, the part with the trait name). It is also how far each trait card is shifted up.
    traitVisibleShare: 0.18,
    // Space in pixels between the shown strips of two trait cards.
    traitGap: 0,

    // A pairwise card is cut to a strip in a row under the animals. This much of it shows from the top,
    // as a share of the card height.
    pairwiseVisibleShare: 0.18,
    // Space in pixels between the animals and the first row of pairwise cards.
    pairwiseGapToAnimals: 10,
    // Space in pixels between two rows of pairwise cards.
    pairwiseGapBetweenRows: 8,
    // Space in pixels between two strips side by side in one row.
    pairwiseGapBetweenStripsInLane: 4,

    // The crocodile and the bird on the two lines of a Symbiosis link (img/symbiosis).
    // Size: width and height as a multiple of the height of a pairwise strip. Both pictures get the same size.
    symbiosisIconSize: 0.85,
    // The pictures sit under the animals. A row with Symbiosis starts its lanes below them.
    // Free space in pixels above and below the picture.
    symbiosisIconGap: 6,
    // 1 is solid, 0 is invisible.
    symbiosisIconOpacity: 1,
};

// Sets the CSS variables the stylesheet reads. Call once, with the element that holds the table.
export function applyTableLayout(el: HTMLElement): void {
    el.style.setProperty('--evo-card-scale', String(TABLE_LAYOUT.cardScale));
    el.style.setProperty('--evo-trait-share', String(TABLE_LAYOUT.traitVisibleShare));
    el.style.setProperty('--evo-trait-gap', `${TABLE_LAYOUT.traitGap}px`);
    el.style.setProperty('--evo-link-share', String(TABLE_LAYOUT.pairwiseVisibleShare));
    el.style.setProperty('--evo-link-gap-animals', `${TABLE_LAYOUT.pairwiseGapToAnimals}px`);
    el.style.setProperty('--evo-role-size', String(TABLE_LAYOUT.symbiosisIconSize));
    el.style.setProperty('--evo-role-opacity', String(TABLE_LAYOUT.symbiosisIconOpacity));
}
