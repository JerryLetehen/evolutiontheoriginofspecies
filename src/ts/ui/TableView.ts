import { animalsOf, AnimalState, BoardState, isFed, TraitState } from '../core/BoardView';
import { CardArt } from './CardArt';
import { traitName } from './TraitNames';

/** How a selectable animal is marked: feed it, put a trait on it, attack with it, or attack it. */
export type AnimalMark = 'feed' | 'place' | 'attacker' | 'target';

/** What the current state lets the player click. Set by the state classes. */
export interface Selection {
    /** Hand cards can be picked. */
    cards: boolean;
    selectedCardId: number | null;
    /** Animals that can be picked, and how they look. */
    animals: { [animalId: number]: AnimalMark };
    /** An animal that is already picked (for example the attacker). */
    selectedAnimalId: number | null;
    /** Show the free places in my row (before, between and after my animals) for a new animal. */
    slots: boolean;
    /** Trait cards on the table that can be picked (Tail Loss). */
    traits?: number[];
}

export const NO_SELECTION: Selection = {
    cards: false, selectedCardId: null, animals: {}, selectedAnimalId: null, slots: false,
};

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
    onSlotClick(position: number): void;
    onTraitClick(cardId: number): void;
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
 * Text label with the trait name under each trait strip. Off for now (owner, 2026-11-27): the art
 * already shows the name. The name stays in the title and aria-label, so screen readers still read it.
 */
const SHOW_TRAIT_NAMES = false;

/** Card types are ids from our own catalog: letters, digits and underscores only. */
function safeType(type: string): string {
    return /^[a-z0-9_]+$/.test(type) ? type : 'blank';
}

/**
 * Draws the whole table into one root element. Phone first (docs/spec/11-frontend.md):
 * rows wrap or scroll, every target is a tap target, and nothing needs hover.
 * One click listener on the root reads data attributes, so re-rendering never loses handlers.
 * Every player sees every card the same way up (docs/spec/11-frontend.md, Orientation).
 */
export class TableView {
    private zoom: HTMLElement;

    constructor(
        private readonly root: HTMLElement,
        private readonly art: CardArt,
        handlers: TableHandlers,
    ) {
        this.zoom = document.createElement('div');
        this.zoom.className = 'evo-zoom';
        this.zoom.hidden = true;
        document.body.appendChild(this.zoom);
        this.zoom.addEventListener('click', () => { this.zoom.hidden = true; });

        this.root.addEventListener('click', (event) => {
            const target = event.target as HTMLElement;
            const slot = target.closest<HTMLElement>('[data-slot]');
            if (slot) {
                handlers.onSlotClick(Number(slot.dataset.slot));
                return;
            }
            const trait = target.closest<HTMLElement>('[data-trait-card-id]');
            if (trait && trait.classList.contains('evo-selectable')) {
                handlers.onTraitClick(Number(trait.dataset.traitCardId));
                return;
            }
            const card = target.closest<HTMLElement>('[data-card-id]');
            if (card && card.classList.contains('evo-selectable')) {
                handlers.onCardClick(Number(card.dataset.cardId));
                return;
            }
            const animal = target.closest<HTMLElement>('[data-animal-id]');
            if (animal && animal.classList.contains('evo-selectable')) {
                handlers.onAnimalClick(Number(animal.dataset.animalId));
                return;
            }
            // Not a move: tap a trait (or any card) to see it big. Works the same on touch and mouse.
            const zoomable = target.closest<HTMLElement>('[data-zoom-type]');
            if (zoomable) {
                this.showZoom(zoomable.dataset.zoomType ?? 'blank', zoomable.dataset.zoomFace === 'bottom');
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

    private showZoom(type: string, bottom: boolean): void {
        const url = this.art.front(safeType(type));
        if (url === null) {
            return;
        }
        this.zoom.innerHTML = `<div class="evo-zoom-card${bottom ? ' evo-face-bottom' : ''}" style="background-image: url('${url}')"></div>`;
        this.zoom.hidden = false;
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
        // Hand, discard and first player are in the BGA player panels (PanelView).
        const passed = board.passed.includes(p.id) ? `<span class="evo-passed">${_('Passed')}</span>` : '';
        const me = input.meId === p.id ? ' evo-me' : '';
        const slots = input.selection.slots && input.meId === p.id;
        const body = slots
            ? this.rowWithSlots(animals, input)
            : animals.length === 0
                ? `<div class="evo-empty">${_('No animals')}</div>`
                : animals.map((a) => this.animal(a, input)).join('');
        return `
            <div class="evo-player${me}" data-player-id="${p.id}">
                <div class="evo-player-head" style="border-color: #${safeColor(p.color)}">
                    <b style="color: #${safeColor(p.color)}">${escapeHtml(p.name)}</b>
                    ${passed}
                </div>
                <div class="evo-animals">${body}</div>
            </div>`;
    }

    /** My row with a place marker before, between and after the animals. Positions are 1-based. */
    private rowWithSlots(animals: AnimalState[], input: TableInput): string {
        const slot = (position: number): string =>
            `<div class="evo-slot" data-slot="${position}" role="button" aria-label="${_('Put the animal here')}">+</div>`;
        const parts = [slot(1)];
        animals.forEach((a, i) => {
            parts.push(this.animal(a, input), slot(i + 2));
        });
        return parts.join('');
    }

    private animal(a: AnimalState, input: TableInput): string {
        const { selection, board } = input;
        const classes = ['evo-animal'];
        if (isFed(a)) {
            classes.push('evo-fed');
        }
        const mark = selection.animals[a.id];
        if (mark) {
            classes.push('evo-selectable', `evo-mark-${mark}`);
        }
        if (selection.selectedAnimalId === a.id) {
            classes.push('evo-selected');
        }
        const poisoned = board.poisoned.includes(a.id)
            ? `<div class="evo-poisoned" title="${_('Will die of poison')}">☠</div>`
            : '';
        const tokens = [
            ...Array(a.red).fill('<span class="evo-token evo-token-red" aria-hidden="true"></span>'),
            ...Array(a.blue).fill('<span class="evo-token evo-token-blue" aria-hidden="true"></span>'),
        ].join('');
        const label = `${a.red + a.blue}/${a.foodNeed}`;
        // Traits sit above the animal, the newest on top (owner decision, 2026-11-27).
        return `
            <div class="evo-animal-stack">
                ${[...a.traits].reverse().map((t) => this.traitStrip(t, selection.traits ?? [])).join('')}
                <div class="${classes.join(' ')}" data-animal-id="${a.id}" role="button"
                     aria-label="${_('Animal')} ${label}">
                    <div class="evo-tokens">${tokens}</div>
                    ${poisoned}
                    <div class="evo-food-label">${label}</div>
                </div>
            </div>`;
    }

    /** The visible strip of a trait card: its chosen trait. A bottom face is the card turned 180 degrees. */
    private traitStrip(t: TraitState, selectable: number[]): string {
        const type = safeType(t.cardType);
        const url = this.art.front(type);
        const face = t.face === 'bottom' ? ' evo-face-bottom' : '';
        const used = t.used ? ' evo-used' : '';
        const pick = selectable.includes(t.cardId) ? ' evo-selectable' : '';
        const fat = t.traitId === 'fat_tissue' && t.fat
            ? `<span class="evo-token evo-token-fat" aria-label="${_('Fat')}"></span>`
            : '';
        const picture = url === null ? '' : `<div class="evo-strip-art${face}" style="background-image: url('${url}')"></div>`;
        const name = traitName(t.traitId);
        const label = SHOW_TRAIT_NAMES || url === null ? `<span class="evo-trait-name">${name}</span>` : '';
        return `
            <div class="evo-trait${used}${pick}" data-trait-card-id="${t.cardId}" data-zoom-type="${type}" data-zoom-face="${t.face}" title="${name}" aria-label="${name}">
                ${picture}
                ${label}
                ${fat}
            </div>`;
    }

    private hand(input: TableInput): string {
        const { hand } = input.board;
        const cards = hand.length === 0
            ? `<div class="evo-empty">${_('No cards')}</div>`
            : hand.map((c) => {
                const type = safeType(c.type);
                const classes = ['evo-card'];
                if (input.selection.cards) {
                    classes.push('evo-selectable');
                }
                if (input.selection.selectedCardId === c.id) {
                    classes.push('evo-selected');
                }
                const url = this.art.front(type);
                const face = url === null
                    ? `<span class="evo-card-label">${_('Blank card')}</span>`
                    : '';
                const style = url === null ? '' : ` style="background-image: url('${url}')"`;
                const blank = url === null ? ' evo-card-blank' : '';
                return `<div class="${classes.join(' ')}${blank}" data-card-id="${c.id}" data-zoom-type="${type}" role="button"${style}>${face}</div>`;
            }).join('');
        return `
            <div class="evo-hand-area">
                <div class="evo-hand-title">${_('My hand')}</div>
                <div class="evo-hand">${cards}</div>
            </div>`;
    }
}
