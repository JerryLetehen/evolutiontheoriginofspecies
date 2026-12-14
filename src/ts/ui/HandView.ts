import { CardArt } from './CardArt';
import { create, placeChildren, setAttr, setBackground, setClass, setText, View, ViewList } from './dom';
import { safeType } from './TableFormat';
import { TableInput } from './TableTypes';

class HandCardView implements View {
    readonly el = create('div', 'evo-card');
    private readonly label = create('span', 'evo-card-label');
    private readonly info = create('div', 'evo-card-info');

    constructor(private readonly art: CardArt) {
        setAttr(this.el, 'role', 'button');
        setAttr(this.info, 'role', 'button');
    }

    update(card: HandCard, input: TableInput): void {
        const type = safeType(card.type);
        const url = this.art.front(type);
        setClass(this.el, 'evo-selectable', input.selection.cards);
        setClass(this.el, 'evo-selected', input.selection.selectedCardId === card.id);
        setClass(this.el, 'evo-card-blank', url === null);
        setAttr(this.el, 'data-card-id', String(card.id));
        setAttr(this.el, 'data-zoom-type', type);
        setBackground(this.el, url);
        setText(this.label, _('Blank card'));
        setText(this.info, 'i');
        setAttr(this.info, 'title', _('Show the card'));
        setAttr(this.info, 'aria-label', _('Show the card'));
        placeChildren(this.el, url === null ? [this.label] : [this.info]);
    }
}

class EmptyHandView implements View {
    readonly el = create('div', 'evo-empty');
}

// My hand.
export class HandView implements View {
    readonly el = create('div', 'evo-hand-area');
    private readonly title = create('div', 'evo-hand-title');
    private readonly cards = create('div', 'evo-hand');
    private readonly empty = new EmptyHandView();
    private readonly list: ViewList<View>;

    constructor(art: CardArt) {
        this.list = new ViewList<View>(this.cards, (key) => (key === 'empty' ? this.empty : new HandCardView(art)));
    }

    update(input: TableInput): void {
        const hand = input.board.hand;
        setText(this.title, _('My hand'));
        if (hand.length === 0) {
            this.list.sync(['empty'], (k) => k, () => setText(this.empty.el, _('No cards')));
        } else {
            this.list.sync(hand, (c) => `card:${c.id}`, (view, c) => (view as HandCardView).update(c, input));
        }
        placeChildren(this.el, [this.title, this.cards]);
    }
}
