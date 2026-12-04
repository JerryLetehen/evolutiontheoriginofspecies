// Distances and cuts of the cards under and around the animals. Change a number, then run `npm run build:ts`.
// They are given to the stylesheet as CSS variables (`applyTableLayout`), and used by the line drawing.
// @see docs/spec/11-frontend.md ("Table details")

export const TABLE_LAYOUT = {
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
};

// Sets the CSS variables the stylesheet reads. Call once, with the element that holds the table.
export function applyTableLayout(el: HTMLElement): void {
    el.style.setProperty('--evo-trait-share', String(TABLE_LAYOUT.traitVisibleShare));
    el.style.setProperty('--evo-trait-gap', `${TABLE_LAYOUT.traitGap}px`);
    el.style.setProperty('--evo-link-share', String(TABLE_LAYOUT.pairwiseVisibleShare));
    el.style.setProperty('--evo-link-gap-animals', `${TABLE_LAYOUT.pairwiseGapToAnimals}px`);
}
