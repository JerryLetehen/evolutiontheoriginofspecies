// @see docs/spec/11-frontend.md

export const SHOW_TRAIT_NAMES = false;

// The part of a card (from its top) that shows when it lies under an animal, as a share of the card height.
// Same number as $evo-strip-share in Game.scss.
export const STRIP_SHARE = 0.2;

export const LINK_COLORS: { [traitId: string]: string } = {
    communication: '#3b7dd8',
    cooperation: '#2e8b57',
    symbiosis: '#d4a017',
};
export const LINK_DEFAULT_COLOR = '#555555';

export function linkColor(traitId: string): string {
    return LINK_COLORS[traitId] ?? LINK_DEFAULT_COLOR;
}

// Player colors come from BGA. Only a plain hex color goes into a style.
export function safeColor(color: string): string {
    return /^[0-9a-fA-F]{6}$/.test(color) ? color : '000000';
}

// Card types come from our own catalog. Anything else falls back to the blank card.
export function safeType(type: string): string {
    return /^[a-z0-9_]+$/.test(type) ? type : 'blank';
}
