import { animalsOf, AnimalState, BoardState, isFed, LinkState, TraitState } from '../core/BoardView';
import { CardArt } from './CardArt';
import { entryKey, layoutRow } from './LinkLayout';
import { traitName } from './TraitNames';

export type AnimalMark = 'feed' | 'place' | 'attacker' | 'target';

export interface Selection {
    cards: boolean;
    selectedCardId: number | null;
    animals: { [animalId: number]: AnimalMark };
    selectedAnimalId: number | null;
    slots: boolean;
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

function escapeHtml(text: string): string {
    return text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function safeColor(color: string): string {
    return /^[0-9a-fA-F]{6}$/.test(color) ? color : '000000';
}

const SHOW_TRAIT_NAMES = false;

// @see docs/spec/11-frontend.md
const LINK_COLORS: { [traitId: string]: string } = {
    communication: '#3b7dd8',
    cooperation: '#2e8b57',
    symbiosis: '#d4a017',
};
const LINK_DEFAULT_COLOR = '#555555';
const LANE_GAP = 4;
const SVG_NS = 'http://www.w3.org/2000/svg';

function linkColor(traitId: string): string {
    return LINK_COLORS[traitId] ?? LINK_DEFAULT_COLOR;
}

function safeType(type: string): string {
    return /^[a-z0-9_]+$/.test(type) ? type : 'blank';
}

// @see docs/spec/11-frontend.md
export class TableView {
    private zoom: HTMLElement;
    private lastInput: TableInput | null = null;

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
        window.addEventListener('resize', () => this.layoutLinks());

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
            const zoomable = target.closest<HTMLElement>('[data-zoom-type]');
            if (zoomable) {
                this.showZoom(zoomable.dataset.zoomType ?? 'blank', zoomable.dataset.zoomFace === 'bottom');
            }
        });
    }

    render(input: TableInput): void {
        const { board } = input;
        this.lastInput = input;
        this.root.innerHTML = `
            ${this.arrowDefs()}
            ${this.info(board)}
            <div class="evo-players">
                ${input.seats.map((p) => this.player(input, p)).join('')}
            </div>
            ${input.meId === null ? '' : this.hand(input)}
        `;
        this.layoutLinks();
    }

    private arrowDefs(): string {
        const colors = [...Object.entries(LINK_COLORS), ['default', LINK_DEFAULT_COLOR]];
        const markers = colors.map(([id, color]) => `
            <marker id="evo-arrow-${id}" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="4" markerHeight="4" orient="auto-start-reverse">
                <path d="M0,0 L10,5 L0,10 z" fill="${color}"></path>
            </marker>`).join('');
        return `<svg class="evo-arrow-defs" width="0" height="0" aria-hidden="true"><defs>${markers}</defs></svg>`;
    }

    private layoutLinks(): void {
        const input = this.lastInput;
        if (input === null) {
            return;
        }
        this.root.querySelectorAll<HTMLElement>('.evo-row-inner').forEach((inner) => {
            const playerId = Number(inner.dataset.rowPlayer);
            const animals = animalsOf(input.board, playerId);
            const ids = new Set(animals.map((a) => a.id));
            const links = input.board.links.filter((l) => ids.has(l.animalA) && ids.has(l.animalB));
            const lanesBox = inner.querySelector<HTMLElement>('.evo-lanes');
            const svg = inner.querySelector<SVGSVGElement>('.evo-link-lines');
            if (links.length === 0 || lanesBox === null || svg === null) {
                return;
            }
            const layout = layoutRow(animals.map((a) => a.id), links);
            const base = inner.getBoundingClientRect();
            const boxes = new Map<number, DOMRect>();
            inner.querySelectorAll<HTMLElement>('.evo-animal[data-animal-id]').forEach((el) => {
                boxes.set(Number(el.dataset.animalId), el.getBoundingClientRect());
            });

            const firstStrip = lanesBox.querySelector<HTMLElement>('[data-link-card-id]');
            const stripH = firstStrip?.offsetHeight ?? 20;
            const stripW = firstStrip?.offsetWidth ?? 64;
            const laneH = stripH + LANE_GAP;
            lanesBox.style.height = `${layout.lanes * laneH + LANE_GAP}px`;
            const lanesTop = lanesBox.getBoundingClientRect().top - base.top;

            const paths: string[] = [];
            for (const link of links) {
                const a = boxes.get(link.animalA);
                const b = boxes.get(link.animalB);
                const strip = lanesBox.querySelector<HTMLElement>(`[data-link-card-id="${link.cardId}"]`);
                if (!a || !b || !strip) {
                    continue;
                }
                const lane = layout.links.get(link.cardId)?.lane ?? 0;
                const entryX = (animalId: number, box: DOMRect): number => {
                    const slot = layout.entries.get(entryKey(link.cardId, animalId)) ?? { index: 0, count: 1 };
                    return box.left - base.left + ((slot.index + 1) * box.width) / (slot.count + 1);
                };
                const xa = entryX(link.animalA, a);
                const xb = entryX(link.animalB, b);
                const center = (a.left + a.width / 2 + b.left + b.width / 2) / 2 - base.left;
                const top = LANE_GAP + lane * laneH;
                strip.style.left = `${center - stripW / 2}px`;
                strip.style.top = `${top}px`;

                const y = lanesTop + top + stripH / 2;
                const color = linkColor(link.traitId);
                const marker = LINK_COLORS[link.traitId] ? link.traitId : 'default';
                const line = (x: number, box: DOMRect, arrow: boolean): string =>
                    `<path d="M${center},${y} H${x} V${box.bottom - base.top + 2}" stroke="${color}"${arrow ? ` marker-end="url(#evo-arrow-${marker})"` : ''}></path>`;
                paths.push(line(xa, a, false), line(xb, b, link.directed));
            }
            svg.innerHTML = paths.join('');
        });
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
        const passed = board.passed.includes(p.id) ? `<span class="evo-passed">${_('Passed')}</span>` : '';
        const me = input.meId === p.id ? ' evo-me' : '';
        const slots = input.selection.slots && input.meId === p.id;
        const body = slots
            ? this.rowWithSlots(animals, input)
            : animals.length === 0
                ? `<div class="evo-empty">${_('No animals')}</div>`
                : animals.map((a) => this.animal(a, input)).join('');
        const ids = new Set(animals.map((a) => a.id));
        const links = board.links.filter((l) => ids.has(l.animalA) && ids.has(l.animalB));
        const lanes = links.length === 0
            ? ''
            : `<div class="evo-lanes">${links.map((l) => this.linkStrip(l, input.selection.traits ?? [])).join('')}</div>
               <svg class="evo-link-lines" xmlns="${SVG_NS}" aria-hidden="true"></svg>`;
        return `
            <div class="evo-player${me}" data-player-id="${p.id}">
                <div class="evo-player-head" style="border-color: #${safeColor(p.color)}">
                    <b style="color: #${safeColor(p.color)}">${escapeHtml(p.name)}</b>
                    ${passed}
                </div>
                <div class="evo-row">
                    <div class="evo-row-inner" data-row-player="${p.id}">
                        <div class="evo-animals">${body}</div>
                        ${lanes}
                    </div>
                </div>
            </div>`;
    }

    private linkStrip(l: LinkState, selectable: number[]): string {
        const type = safeType(l.cardType);
        const url = this.art.front(type);
        const face = l.face === 'bottom' ? ' evo-face-bottom' : '';
        const pick = selectable.includes(l.cardId) ? ' evo-selectable' : '';
        const name = traitName(l.traitId);
        const picture = url === null ? `<span class="evo-trait-name">${name}</span>` : `<div class="evo-strip-art${face}" style="background-image: url('${url}')"></div>`;
        return `
            <div class="evo-trait evo-link-strip${pick}" data-link-card-id="${l.cardId}" data-trait-card-id="${l.cardId}"
                 data-zoom-type="${type}" data-zoom-face="${l.face}" title="${name}" aria-label="${name}"
                 style="border-color: ${linkColor(l.traitId)}">
                ${picture}
            </div>`;
    }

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
            ...Array(a.red).fill(`<span class="evo-token evo-token-red" title="${_('Red food token (from the food bank)')}" aria-hidden="true"></span>`),
            ...Array(a.blue).fill(`<span class="evo-token evo-token-blue" title="${_('Blue food token (from a trait)')}" aria-hidden="true"></span>`),
        ].join('');
        const label = `${a.red + a.blue}/${a.foodNeed}`;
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

    private traitStrip(t: TraitState, selectable: number[]): string {
        const type = safeType(t.cardType);
        const url = this.art.front(type);
        const face = t.face === 'bottom' ? ' evo-face-bottom' : '';
        const used = t.used ? ' evo-used' : '';
        const pick = selectable.includes(t.cardId) ? ' evo-selectable' : '';
        const fat = t.traitId === 'fat_tissue' && t.fat
            ? `<span class="evo-token evo-token-fat" title="${_('Fat token: can become food later')}" aria-label="${_('Fat')}"></span>`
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
