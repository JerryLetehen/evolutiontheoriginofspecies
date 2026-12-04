import { BoardState } from '../core/BoardView';
import { create, placeChildren, setText, View } from './dom';

function labeled(className: string, valueId: string | null): { el: HTMLElement; label: Text; value: HTMLElement } {
    const el = create('span', className);
    const label = document.createTextNode('');
    const value = create('b');
    if (valueId !== null) {
        value.id = valueId;
    }
    el.append(label, value);
    return { el, label, value };
}

// Turn number, food bank and deck count.
export class InfoView implements View {
    readonly el = create('div', 'evo-info');
    private readonly turn = labeled('', null);
    private readonly bank = labeled('evo-food-bank', 'evo-food-bank');
    private readonly deck = labeled('', 'evo-deck-count');
    private readonly lastTurn = create('span', 'evo-last-turn');

    update(board: BoardState): void {
        this.turn.label.data = `${_('Turn')} `;
        this.bank.label.data = `${_('Food bank')} `;
        this.deck.label.data = `${_('Deck')} `;
        setText(this.turn.value, String(board.turnNo));
        setText(this.bank.value, String(board.foodBank));
        setText(this.deck.value, String(board.deckCount));
        setText(this.lastTurn, _('Last turn'));
        placeChildren(this.el, [
            this.turn.el, this.bank.el, this.deck.el,
            ...(board.lastTurn ? [this.lastTurn] : []),
        ]);
    }
}
