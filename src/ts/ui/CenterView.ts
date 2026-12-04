import { BoardState } from '../core/BoardView';
import { create, placeChildren, setText, View, ViewList } from './dom';
import { PileView } from './PileView';
import { TokenView } from './TokenView';

function labeled(valueId: string | null): { el: HTMLElement; label: Text; value: HTMLElement } {
    const el = create('span');
    const label = document.createTextNode('');
    const value = create('b');
    if (valueId !== null) {
        value.id = valueId;
    }
    el.append(label, value);
    return { el, label, value };
}

// The middle of the table: turn number, deck pile, food bank and the blue token supply.
// @see docs/spec/11-frontend.md ("Seat layout")
export class CenterView implements View {
    readonly el = create('div', 'evo-center');
    private readonly turn = labeled(null);
    private readonly lastTurn = create('span', 'evo-last-turn');
    private readonly head = create('div', 'evo-center-head');
    private readonly things = create('div', 'evo-center-things');
    private readonly deck = new PileView('deck', _('Deck'), _('Cards in the deck'));
    private readonly bank = create('div', 'evo-bank');
    private readonly bankTokens = create('div', 'evo-bank-tokens');
    private readonly bankLabel = labeled('evo-food-bank');
    private readonly tokens = new ViewList<TokenView>(this.bankTokens, () => new TokenView('red'));
    private readonly supply = create('div', 'evo-supply');
    private readonly supplyToken = new TokenView('blue');
    private readonly supplyLabel = create('span', 'evo-supply-label');

    constructor() {
        this.deck.el.querySelector('.evo-pile-count')?.setAttribute('id', 'evo-deck-count');
        this.bankLabel.el.className = 'evo-bank-label';
        this.supply.append(this.supplyToken.el, this.supplyLabel);
        placeChildren(this.bank, [this.bankTokens, this.bankLabel.el]);
        placeChildren(this.things, [this.deck.el, this.bank, this.supply]);
    }

    update(board: BoardState): void {
        this.turn.label.data = `${_('Turn')} `;
        setText(this.turn.value, String(board.turnNo));
        setText(this.lastTurn, _('Last turn'));
        placeChildren(this.head, [this.turn.el, ...(board.lastTurn ? [this.lastTurn] : [])]);

        this.deck.update(board.deckCount);

        this.tokens.sync(
            Array.from({ length: board.foodBank }, (_x, i) => i),
            (i) => `bank:${i}`,
            () => undefined,
        );
        this.bankLabel.label.data = `${_('Food bank')} `;
        setText(this.bankLabel.value, String(board.foodBank));
        setText(this.supplyLabel, _('Blue tokens'));
        this.supply.title = _('Blue tokens come from traits');

        placeChildren(this.el, [this.head, this.things]);
    }
}
