import { BoardState } from '../core/BoardView';

/**
 * Our part of the BGA player panels (top right on desktop, above the game on phones):
 * cards in hand, cards in the discard pile, the first player marker.
 * A player who passed in the current phase gets a grayed panel.
 * The score on the panel is BGA's own counter, set by the server (live score).
 */
export class PanelView {
    private readonly slots = new Map<number, HTMLElement>();

    constructor(private readonly bga: EvolutionBga, playerIds: number[]) {
        playerIds.forEach((id) => {
            const slot = document.createElement('div');
            slot.className = 'evo-panel';
            this.bga.playerPanels.getElement(id).appendChild(slot);
            this.slots.set(id, slot);
        });
    }

    render(board: BoardState): void {
        this.slots.forEach((slot, id) => {
            const first = board.firstPlayerId === id
                ? `<span class="evo-panel-first" title="${_('First player')}">${_('First player')}</span>`
                : '';
            slot.innerHTML = `
                <span class="evo-panel-item" title="${_('Cards in hand')}">${_('Hand')} <b>${board.handCounts[id] ?? 0}</b></span>
                <span class="evo-panel-item" title="${_('Cards in the discard pile')}">${_('Discard')} <b>${board.discardCounts[id] ?? 0}</b></span>
                ${first}`;

            if (board.passed.includes(id)) {
                this.bga.gameui.disablePlayerPanel(id);
            } else {
                this.bga.gameui.enablePlayerPanel(id);
            }
        });
    }
}
