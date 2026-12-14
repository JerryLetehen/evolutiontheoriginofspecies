import { AnimalState, BoardState, isFed } from '../core/BoardView';
import { CardArt } from './CardArt';
import { create, placeChildren, setAttr, setClass, setText, View, ViewList } from './dom';
import { TokenView } from './TokenView';
import { Selection } from './TableTypes';
import { TraitStripView } from './TraitStripView';

// The animal card itself (card back) with its food tokens.
class AnimalCardView implements View {
    readonly el = create('div', 'evo-animal');
    private readonly tokenBox = create('div', 'evo-tokens');
    private readonly tokens: ViewList<TokenView>;
    private readonly poisoned = create('div', 'evo-poisoned');
    private readonly foodLabel = create('div', 'evo-food-label');

    constructor() {
        this.tokens = new ViewList<TokenView>(this.tokenBox, (key) => new TokenView(key.startsWith('red') ? 'red' : 'blue'));
        setAttr(this.el, 'role', 'button');
        setText(this.poisoned, '☠');
    }

    update(a: AnimalState, selection: Selection, board: BoardState): void {
        const mark = selection.animals[a.id];
        for (const m of ['feed', 'place', 'attacker', 'target']) {
            setClass(this.el, `evo-mark-${m}`, m === mark);
        }
        setClass(this.el, 'evo-fed', isFed(a));
        setClass(this.el, 'evo-selectable', mark !== undefined);
        setClass(this.el, 'evo-selected', selection.selectedAnimalId === a.id);
        setAttr(this.el, 'data-animal-id', String(a.id));

        const label = `${a.red + a.blue}/${a.foodNeed}`;
        setAttr(this.el, 'aria-label', `${_('Animal')} ${label}`);
        setText(this.foodLabel, label);
        setAttr(this.poisoned, 'title', _('Will die of poison'));
        setAttr(this.poisoned, 'role', 'button');

        const kinds = [
            ...Array.from({ length: a.red }, (_x, i) => `red:${i}`),
            ...Array.from({ length: a.blue }, (_x, i) => `blue:${i}`),
        ];
        this.tokens.sync(kinds, (key) => key, () => undefined);

        placeChildren(this.el, [
            this.tokenBox,
            ...(board.poisoned.includes(a.id) ? [this.poisoned] : []),
            this.foodLabel,
        ]);
    }
}

// One animal with its trait strips above it. Keys are card ids, so a strip keeps its element
// while the animal changes around it.
export class AnimalStackView implements View {
    readonly el = create('div', 'evo-animal-stack');
    private readonly card = new AnimalCardView();
    private readonly parts: ViewList<View>;

    constructor(art: CardArt) {
        this.parts = new ViewList<View>(this.el, (key) => (key === 'animal' ? this.card : new TraitStripView(art)));
    }

    update(a: AnimalState, selection: Selection, board: BoardState): void {
        const items = [...[...a.traits].reverse().map((t) => `trait:${t.cardId}`), 'animal'];
        const byKey = new Map(a.traits.map((t) => [`trait:${t.cardId}`, t]));
        // The newest trait is first in `items`: it is at the top of the stack (up 0). The oldest is next to the animal.
        const upOf = new Map(items.map((key, i) => [key, i]));
        this.el.style.setProperty('--evo-traits', String(a.traits.length));
        this.parts.sync(items, (key) => key, (view, key) => {
            if (view instanceof TraitStripView) {
                view.place(upOf.get(key) ?? 0);
                view.update(byKey.get(key) as AnimalState['traits'][number], selection.traits ?? []);
            } else {
                this.card.update(a, selection, board);
            }
        });
    }
}
