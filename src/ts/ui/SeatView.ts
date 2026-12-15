import { animalsOf, AnimalState, LinkState } from '../core/BoardView';
import { AnimalStackView } from './AnimalView';
import { CardArt } from './CardArt';
import { create, placeChildren, setBackground, setClass, setText, View, ViewList } from './dom';
import { entryKey, layoutRow, RowLayout } from './LinkLayout';
import { linkColor, safeColor } from './TableFormat';
import { TABLE_LAYOUT } from './TableLayout';
import { PlayerInfo, TableInput } from './TableTypes';
import { LinkStripView } from './TraitStripView';
import { PileView } from './PileView';
import { logicalRect } from './Rects';

const SVG_NS = 'http://www.w3.org/2000/svg';
// Lines end this many pixels below the animal box (see the line drawing below).
const ICON_OFFSET = 2;

// Where a line enters an animal: the entry points of an animal are spread along its bottom edge.
function entryX(layout: RowLayout, base: DOMRect, cardId: number, animalId: number, box: DOMRect): number {
    const slot = layout.entries.get(entryKey(cardId, animalId)) ?? { index: 0, count: 1 };
    return box.left - base.left + ((slot.index + 1) * box.width) / (slot.count + 1);
}

class EmptyView implements View {
    readonly el = create('div', 'evo-empty');
}

// One player's area: name, animal row, and the lanes with link lines under the row.
// @see docs/spec/11-frontend.md
export class SeatView implements View {
    readonly el = create('div', 'evo-player');
    private readonly head = create('div', 'evo-player-head');
    private readonly name = create('b');
    private readonly passed = create('span', 'evo-passed');
    private readonly firstMarker = create('span', 'evo-first-marker');
    private readonly body = create('div', 'evo-player-body');
    private readonly piles = create('div', 'evo-piles');
    private readonly handPile = new PileView('hand', _('Hand'), _('Cards in hand'));
    private readonly discardPile = new PileView('discard', _('Discard'), _('Cards in the discard pile'));
    private readonly row = create('div', 'evo-row');
    private readonly inner = create('div', 'evo-row-inner');
    private readonly animalBox = create('div', 'evo-animals');
    private readonly lanes = create('div', 'evo-lanes');
    private readonly lines = document.createElementNS(SVG_NS, 'svg');
    private readonly roles = create('div', 'evo-link-roles');
    private readonly empty = new EmptyView();
    private readonly animals: ViewList<View>;
    private readonly strips: ViewList<LinkStripView>;
    private seatAnimals: AnimalState[] = [];
    private seatLinks: LinkState[] = [];

    constructor(private readonly cards: CardArt) {
        this.animals = new ViewList<View>(
            this.animalBox,
            (key) => (key === 'empty' ? this.empty : new AnimalStackView(cards)),
        );
        this.strips = new ViewList<LinkStripView>(this.lanes, () => new LinkStripView(cards));
        this.row.appendChild(this.inner);
        this.lines.setAttribute('class', 'evo-link-lines');
        this.lines.setAttribute('aria-hidden', 'true');
        setText(this.passed, _('Passed'));
        setText(this.firstMarker, _('First player'));
        this.firstMarker.title = _('The turn starts with this player');
    }

    update(input: TableInput, p: PlayerInfo): void {
        const { board, selection } = input;
        const animals = animalsOf(board, p.id);
        const ids = new Set(animals.map((a) => a.id));
        const links = board.links.filter((l) => ids.has(l.animalA) && ids.has(l.animalB));
        this.seatAnimals = animals;
        this.seatLinks = links;

        setClass(this.el, 'evo-me', input.meId === p.id);
        setClass(this.el, 'evo-first', board.firstPlayerId === p.id);
        this.el.dataset.playerId = String(p.id);
        this.head.style.borderColor = `#${safeColor(p.color)}`;
        this.name.style.color = `#${safeColor(p.color)}`;
        setText(this.name, p.name);
        placeChildren(this.head, [
            this.name,
            ...(board.firstPlayerId === p.id ? [this.firstMarker] : []),
            ...(board.passed.includes(p.id) ? [this.passed] : []),
        ]);
        // I see my own hand below the table, so only the other seats show a hand pile.
        this.handPile.update(board.handCounts[p.id] ?? 0);
        this.discardPile.update(board.discardCounts[p.id] ?? 0);
        placeChildren(this.piles, [this.discardPile.el, ...(input.meId === p.id ? [] : [this.handPile.el])]);
        this.inner.dataset.rowPlayer = String(p.id);

        if (animals.length === 0) {
            this.animals.sync(['empty'], (k) => k, () => setText(this.empty.el, _('No animals')));
        } else {
            this.animals.sync(animals, (a) => `animal:${a.id}`, (view, a) => (view as AnimalStackView).update(a, selection, board));
        }

        this.strips.sync(links, (l) => `link:${l.cardId}`, (view, l) => view.update(l, selection.traits ?? []));
        placeChildren(this.inner, [this.animalBox, ...(links.length === 0 ? [] : [this.lanes, this.lines, this.roles])]);
        placeChildren(this.body, [this.piles, this.row]);
        placeChildren(this.el, [this.head, this.body]);
    }

    // Measures the animals and strips, then places the strips and draws the lines.
    // Call after the row is in the page. Lanes and lines are screen-only code, never rules.
    layoutLinks(): void {
        const animals = this.seatAnimals;
        const links = this.seatLinks;
        if (links.length === 0) {
            return;
        }
        const layout = layoutRow(animals.map((a) => a.id), links);
        const base = logicalRect(this.inner);
        const boxes = new Map<number, DOMRect>();
        this.inner.querySelectorAll<HTMLElement>('.evo-animal[data-animal-id]').forEach((el) => {
            boxes.set(Number(el.dataset.animalId), logicalRect(el));
        });

        const firstStrip = this.lanes.querySelector<HTMLElement>('[data-link-card-id]');
        const stripH = firstStrip?.offsetHeight ?? 20;
        const stripW = firstStrip?.offsetWidth ?? 64;
        // The first row starts at the top of the lanes box. The gap to the animals is the margin of the box (CSS).
        const laneH = stripH + TABLE_LAYOUT.pairwiseGapBetweenRows;
        this.lanes.style.height = `${layout.lanes * laneH - TABLE_LAYOUT.pairwiseGapBetweenRows}px`;
        // The Symbiosis pictures sit right under the animals, on the vertical lines. Only lines are there, never a strip.
        // A row with a directed link gets room for them: the lanes start below the pictures.
        const iconH = stripH * TABLE_LAYOUT.symbiosisIconSize;
        const iconRoom = ICON_OFFSET + 2 * TABLE_LAYOUT.symbiosisIconGap + iconH;
        const hasIcons = links.some((l) => l.directed);
        this.lanes.style.marginTop = hasIcons ? `${Math.max(TABLE_LAYOUT.pairwiseGapToAnimals, iconRoom)}px` : '';
        const lanesTop = logicalRect(this.lanes).top - base.top;

        const centers = this.stripCenters(links, layout, boxes, base, stripW);

        const paths: SVGPathElement[] = [];
        const roles: HTMLElement[] = [];
        for (const link of links) {
            const a = boxes.get(link.animalA);
            const b = boxes.get(link.animalB);
            const strip = this.lanes.querySelector<HTMLElement>(`[data-link-card-id="${link.cardId}"]`);
            if (!a || !b || !strip) {
                continue;
            }
            const lane = layout.links.get(link.cardId)?.lane ?? 0;
            const xa = entryX(layout, base, link.cardId, link.animalA, a);
            const xb = entryX(layout, base, link.cardId, link.animalB, b);
            // The strip is centered between the two points where its lines enter the animals (not between the
            // animal centers: with several links the entry points are not at the centers). Links of one lane that
            // would touch are pushed apart by `stripGapInLane`.
            const center = centers.get(link.cardId) ?? (xa + xb) / 2;
            const top = lane * laneH;
            strip.style.left = `${center - stripW / 2}px`;
            strip.style.top = `${top}px`;

            const y = lanesTop + top + stripH / 2;
            const line = (x: number, box: DOMRect): SVGPathElement => {
                const path = document.createElementNS(SVG_NS, 'path');
                path.setAttribute('d', `M${center},${y} H${x} V${box.bottom - base.top + 2}`);
                path.setAttribute('stroke', linkColor(link.traitId));
                return path;
            };
            paths.push(line(xa, a), line(xb, b));
            if (link.directed) {
                // A directed link (Symbiosis): a picture on each vertical line, under the animal, says which animal is which.
                const at = (box: DOMRect): number => box.bottom - base.top + ICON_OFFSET
                    + TABLE_LAYOUT.symbiosisIconGap + (stripH * TABLE_LAYOUT.symbiosisIconSize) / 2;
                roles.push(this.roleIcon('symbiont', xa, at(a)), this.roleIcon('protected', xb, at(b)));
            }
        }
        this.lines.replaceChildren(...paths);
        this.roles.replaceChildren(...roles);
    }

    // Where each strip is centered: halfway between the two points where its lines enter the animals.
    // In one lane, two strips never overlap: the right one moves right when needed.
    private stripCenters(
        links: LinkState[],
        layout: RowLayout,
        boxes: Map<number, DOMRect>,
        base: DOMRect,
        stripW: number,
    ): Map<number, number> {
        const wanted = links
            .filter((l) => boxes.has(l.animalA) && boxes.has(l.animalB))
            .map((l) => ({
                cardId: l.cardId,
                lane: layout.links.get(l.cardId)?.lane ?? 0,
                center: (
                    entryX(layout, base, l.cardId, l.animalA, boxes.get(l.animalA) as DOMRect)
                    + entryX(layout, base, l.cardId, l.animalB, boxes.get(l.animalB) as DOMRect)
                ) / 2,
            }))
            .sort((x, y) => x.lane - y.lane || x.center - y.center);
        const centers = new Map<number, number>();
        let lane = -1;
        let nextFree = 0;
        for (const item of wanted) {
            if (item.lane !== lane) {
                lane = item.lane;
                nextFree = -Infinity;
            }
            const center = Math.max(item.center, nextFree + stripW / 2);
            centers.set(item.cardId, center);
            nextFree = center + stripW / 2 + TABLE_LAYOUT.pairwiseGapBetweenStripsInLane;
        }
        return centers;
    }

    // The first animal of a directed link is the symbiont (it protects), the second is the protected one.
    // Tap the picture to read what the animal does (the note of TableView).
    private roleIcon(role: 'symbiont' | 'protected', x: number, y: number): HTMLElement {
        const icon = create('button', `evo-link-role evo-role-${role}`);
        const text = role === 'symbiont'
            ? _('Symbiont. While it lives, its partner cannot be attacked. The partner can take food only after the symbiont has been fed.')
            : _('Protected animal. It cannot be attacked while its symbiont lives. It can take food only after the symbiont has been fed.');
        icon.dataset.note = text;
        icon.setAttribute('aria-label', text);
        icon.style.left = `${x}px`;
        icon.style.top = `${y}px`;
        setBackground(icon, this.cards.symbiosisRole(role));
        return icon;
    }
}
