import { create, setAttr, View } from './dom';

export type TokenKind = 'red' | 'blue';

// One food token. The picture comes from the CSS (img/tokens).
export class TokenView implements View {
    readonly el: HTMLElement;

    constructor(kind: TokenKind) {
        this.el = create('span', `evo-token evo-token-${kind}`);
        setAttr(this.el, 'title', kind === 'red' ? _('Red food token (from the food bank)') : _('Blue food token (from a trait)'));
        setAttr(this.el, 'aria-hidden', 'true');
    }
}
