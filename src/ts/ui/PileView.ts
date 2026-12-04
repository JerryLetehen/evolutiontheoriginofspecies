import { create, setClass, setText, View } from './dom';

export type PileKind = 'deck' | 'hand' | 'discard';

// A pile of card backs with a big number: the deck, a hand, or a discard pile.
// Hand: fanned and tilted. Discard: flat and dimmed. Deck: straight stack.
// @see docs/spec/11-frontend.md ("Piles")
export class PileView implements View {
    readonly el: HTMLElement;
    private readonly count = create('span', 'evo-pile-count');

    constructor(kind: PileKind, label: string, title: string) {
        this.el = create('div', `evo-pile evo-pile-${kind}`);
        this.el.title = title;
        const stack = create('div', 'evo-pile-stack');
        stack.appendChild(this.count);
        const caption = create('span', 'evo-pile-label');
        setText(caption, label);
        this.el.append(stack, caption);
    }

    update(size: number): void {
        setText(this.count, String(size));
        setClass(this.el, 'evo-pile-empty', size === 0);
    }
}
