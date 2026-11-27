import { animalsOf, AnimalState, BoardState, isFed } from '../core/BoardView';

/** What the current state lets the player click. Set by the state classes. */
export interface Selection {
    /** Hand cards can be picked. */
    cards: boolean;
    selectedCardId: number | null;
    /** Animals that can be picked. */
    animalIds: number[];
}

export const NO_SELECTION: Selection = { cards: false, selectedCardId: null, animalIds: [] };

export interface PlayerInfo {
    id: number;
    name: string;
    color: string;
}

export interface TableInput {
    board: BoardState;
    /** Seat order for display: opponents first (after me, clockwise), me last. */
    seats: PlayerInfo[];
    meId: number | null;
    selection: Selection;
}

export interface TableHandlers {
    onCardClick(cardId: number): void;
    onAnimalClick(animalId: number): void;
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

/** Only hex colors from BGA are used in styles. Anything else falls back to black. */
function safeColor(color: string): string {
    return /^[0-9a-fA-F]{6}$/.test(color) ? color : '000000';
}

/**
 * Draws the whole table into one root element. Phone first (docs/spec/11-frontend.md):
 * rows wrap, every target is a tap target, and nothing needs hover.
 * One click listener on the root reads data attributes, so re-rendering never loses handlers.
 */
export class TableView {
    constructor(
        private readonly root: HTMLElement,
        handlers: TableHandlers,
    ) {
        this.root.addEventListener('click', (event) => {
            const target = event.target as HTMLElement;
            const card = target.closest<HTMLElement>('[data-card-id]');
            if (card && card.classList.contains('evo-selectable')) {
                handlers.onCardClick(Number(card.dataset.cardId));
                return;
            }
            const animal = target.closest<HTMLElement>('[data-animal-id]');
            if (animal && animal.classList.contains('evo-selectable')) {
                handlers.onAnimalClick(Number(animal.dataset.animalId));
            }
        });
    }

    render(input: TableInput): void {
        const { board } = input;
        this.root.innerHTML = `
            ${this.info(board)}
            <div class="evo-players">
                ${input.seats.map((p) => this.player(input, p)).join('')}
            </div>
            ${input.meId === null ? '' : this.hand(input)}
        `;
    }

    private info(board: BoardState): string {
        const lastTurn = board.lastTurn ? `<span class="evo-last-turn">${_('Last turn')}</span>` : '';
        return `
            <div class="evo-info">
                <span>${_('Turn')} <b>${board.turnNo}</b></span>
                <span class="evo-food-bank">${_('Food bank')} <b id="evo-food-bank">${board.foodBank}</b></span>
                <span>${_('Deck')} <b id="evo-deck-count">${board.deckCount}</b></span>
                ${lastTurn}
            </div>`;
    }

    private player(input: TableInput, p: PlayerInfo): string {
        const { board } = input;
        const animals = animalsOf(board, p.id);
        const passed = board.passed.includes(p.id) ? `<span class="evo-passed">${_('Passed')}</span>` : '';
        const first = board.firstPlayerId === p.id ? `<span class="evo-first">${_('First player')}</span>` : '';
        const me = input.meId === p.id ? ' evo-me' : '';
        const body = animals.length === 0
            ? `<div class="evo-empty">${_('No animals')}</div>`
            : animals.map((a) => this.animal(a, input.selection)).join('');
        return `
            <div class="evo-player${me}" data-player-id="${p.id}">
                <div class="evo-player-head" style="border-color: #${safeColor(p.color)}">
                    <b style="color: #${safeColor(p.color)}">${escapeHtml(p.name)}</b>
                    <span>${_('Hand')} ${board.handCounts[p.id] ?? 0}</span>
                    <span>${_('Discard')} ${board.discardCounts[p.id] ?? 0}</span>
                    ${first}${passed}
                </div>
                <div class="evo-animals">${body}</div>
            </div>`;
    }

    private animal(a: AnimalState, selection: Selection): string {
        const classes = ['evo-animal'];
        if (isFed(a)) {
            classes.push('evo-fed');
        }
        if (selection.animalIds.includes(a.id)) {
            classes.push('evo-selectable');
        }
        const tokens = [
            ...Array(a.red).fill('<span class="evo-token evo-token-red" aria-hidden="true"></span>'),
            ...Array(a.blue).fill('<span class="evo-token evo-token-blue" aria-hidden="true"></span>'),
        ].join('');
        const label = `${a.red + a.blue}/${a.foodNeed}`;
        return `
            <div class="${classes.join(' ')}" data-animal-id="${a.id}" role="button"
                 aria-label="${_('Animal')} ${label}">
                <div class="evo-tokens">${tokens}</div>
                <div class="evo-food-label">${label}</div>
            </div>`;
    }

    private hand(input: TableInput): string {
        const { hand } = input.board;
        const cards = hand.length === 0
            ? `<div class="evo-empty">${_('No cards')}</div>`
            : hand.map((c) => {
                const classes = ['evo-card', `evo-card-${c.type}`];
                if (input.selection.cards) {
                    classes.push('evo-selectable');
                }
                if (input.selection.selectedCardId === c.id) {
                    classes.push('evo-selected');
                }
                return `<div class="${classes.join(' ')}" data-card-id="${c.id}" role="button">
                            <span class="evo-card-label">${_('Blank card')}</span>
                        </div>`;
            }).join('');
        return `
            <div class="evo-hand-area">
                <div class="evo-hand-title">${_('My hand')}</div>
                <div class="evo-hand">${cards}</div>
            </div>`;
    }
}
