import { BoardState } from '../core/BoardView';

export interface PanelInfo {
    board: BoardState;
    playerNames: { [playerId: number]: string };
    handCounts: { [playerId: number]: number };
    deckCount: number;
    myHandSize: number;
}

/** Player names are typed by users, so never put them into HTML unescaped. */
function escapeHtml(text: string): string {
    return text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

/** Slice 0 screen: turn, food bank, who passed, cards. Real board comes in slice 1. */
export class StatusPanel {
    constructor(private readonly root: HTMLElement) {
    }

    render(info: PanelInfo): void {
        const { board } = info;
        const name = (id: number): string => escapeHtml(info.playerNames[id] ?? String(id));
        const passed = board.passed.map(name).join(', ') || '-';
        const first = name(board.firstPlayerId);
        const hands = Object.entries(info.handCounts)
            .map(([id, count]) => `${name(Number(id))}: ${count}`)
            .join(' | ');

        this.root.innerHTML = `
            <div class="evo-row"><span class="evo-label">${_('Turn')}</span> <span id="evo-turn">${board.turnNo}</span></div>
            <div class="evo-row"><span class="evo-label">${_('First player')}</span> ${first}</div>
            <div class="evo-row"><span class="evo-label">${_('Food bank')}</span> <span id="evo-food-bank">${board.foodBank}</span></div>
            <div class="evo-row"><span class="evo-label">${_('Passed')}</span> ${passed}</div>
            <div class="evo-row"><span class="evo-label">${_('Cards in hand')}</span> ${hands}</div>
            <div class="evo-row"><span class="evo-label">${_('Deck')}</span> ${info.deckCount}</div>
            <div class="evo-row"><span class="evo-label">${_('My hand')}</span> ${info.myHandSize}</div>
        `;
    }
}
