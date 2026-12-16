import { LinkState, TraitState } from '../core/BoardView';
import { CardArt } from './CardArt';
import { create, placeChildren, setAttr, setBackground, setClass, setText, View } from './dom';
import { linkColor, SHOW_TRAIT_NAMES, safeType } from './TableFormat';
import { traitName } from './TraitNames';

// The visible strip of one trait card under an animal.
// @see docs/spec/11-frontend.md
export class TraitStripView implements View {
    readonly el = create('div', 'evo-trait');
    private readonly art = create('div', 'evo-strip-art');
    private readonly label = create('span', 'evo-trait-name');
    private readonly fat = create('span', 'evo-token evo-token-fat');

    constructor(private readonly cards: CardArt) {
    }

    // `up` is the number of strips between this card and the top of the stack: 0 for the newest trait,
    // 1 for the one before, and so on. An older card lies above a newer one (higher z-index), so it hides
    // the lower part of the newer card.
    place(up: number): void {
        this.el.style.setProperty('--evo-up', String(up));
        this.el.style.zIndex = String(up + 1);
    }

    update(t: TraitState, selectable: readonly number[]): void {
        const type = safeType(t.cardType);
        const url = this.cards.front(type);
        const name = traitName(t.traitId);

        setClass(this.el, 'evo-used', t.used || t.resting);
        setClass(this.el, 'evo-selectable', selectable.includes(t.cardId));
        setAttr(this.el, 'data-trait-card-id', String(t.cardId));
        setAttr(this.el, 'data-zoom-type', type);
        setAttr(this.el, 'data-zoom-face', t.face);
        setAttr(this.el, 'title', name);
        setAttr(this.el, 'aria-label', name);

        setClass(this.art, 'evo-face-bottom', t.face === 'bottom');
        setBackground(this.art, url);
        setText(this.label, name);

        const showFat = t.traitId === 'fat_tissue' && t.fat;
        setAttr(this.fat, 'title', _('Fat token: can become food later'));
        setAttr(this.fat, 'aria-label', _('Fat'));

        placeChildren(this.el, [
            ...(url === null ? [] : [this.art]),
            ...(SHOW_TRAIT_NAMES || url === null ? [this.label] : []),
            ...(showFat ? [this.fat] : []),
        ]);
    }
}

// A pairwise card, drawn as a strip in a lane under the animal row.
export class LinkStripView implements View {
    readonly el = create('div', 'evo-trait evo-link-strip');
    private readonly art = create('div', 'evo-strip-art');
    private readonly label = create('span', 'evo-trait-name');

    constructor(private readonly cards: CardArt) {
    }

    update(l: LinkState, selectable: readonly number[]): void {
        const type = safeType(l.cardType);
        const url = this.cards.front(type);
        const name = traitName(l.traitId);

        setClass(this.el, 'evo-selectable', selectable.includes(l.cardId));
        setAttr(this.el, 'data-link-card-id', String(l.cardId));
        setAttr(this.el, 'data-trait-card-id', String(l.cardId));
        setAttr(this.el, 'data-zoom-type', type);
        setAttr(this.el, 'data-zoom-face', l.face);
        setAttr(this.el, 'title', name);
        setAttr(this.el, 'aria-label', name);
        this.el.style.borderColor = linkColor(l.traitId);

        setClass(this.art, 'evo-face-bottom', l.face === 'bottom');
        setBackground(this.art, url);
        setText(this.label, name);

        placeChildren(this.el, [url === null ? this.label : this.art]);
    }
}
