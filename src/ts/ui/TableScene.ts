import { AttackArrow } from './AttackArrow';
import { CardArt } from './CardArt';
import { CenterView } from './CenterView';
import { Motion } from './Motion';
import { create, placeChildren, setClass, ViewList } from './dom';
import { HandView } from './HandView';
import { ringClass, ringSlots } from './SeatRing';
import { SeatView } from './SeatView';
import { applyTableLayout } from './TableLayout';
import { PlayerInfo, TableInput } from './TableTypes';

// The table as a scene that lives for the whole game. `sync` moves it to the new state:
// it creates what is new, updates what stays, and removes what is gone.
// Seats and the center sit in one box. On a narrow screen it is a column (furthest player on top,
// then the next players, the center, me). On a wide screen it is a grid with the seats on an oval.
// @see docs/spec/11-frontend.md
export class TableScene {
    private readonly center = new CenterView();
    private readonly field = create('div', 'evo-field');
    private lastFieldWidth = 0;
    private readonly playersBox = create('div', 'evo-players');
    private readonly attackLayer = create('div', 'evo-attack-layer');
    private readonly seats: ViewList<SeatView>;
    private readonly hand: HandView;
    readonly arrow: AttackArrow;

    constructor(
        private readonly root: HTMLElement,
        art: CardArt,
        motion: Motion,
    ) {
        applyTableLayout(root);
        this.arrow = new AttackArrow(this.attackLayer, this.field, motion);
        this.seats = new ViewList<SeatView>(
            this.playersBox,
            () => new SeatView(art),
            (els) => (els.length === 0 ? [this.center.el] : [...els.slice(0, -1), this.center.el, els[els.length - 1]]),
        );
        this.hand = new HandView(art);
    }

    // `measure` is false only for the drift check, which builds a scene that is not in the page.
    sync(input: TableInput, measure = true): void {
        const { bottom, others } = TableScene.split(input);
        const slots = ringSlots(input.seats.length);
        const slotOf = new Map(others.map((p, i) => [p.id, slots[i]]));

        this.center.update(input.board);
        for (const cls of ['evo-ring-2', 'evo-ring-3', 'evo-ring-n']) {
            setClass(this.playersBox, cls, cls === ringClass(input.seats.length));
        }
        const order = [...others].reverse();
        if (bottom !== undefined) {
            order.push(bottom);
        }
        this.seats.sync(order, (p: PlayerInfo) => `seat:${p.id}`, (view, p) => {
            view.update(input, p);
            const slot = slotOf.get(p.id);
            setClass(view.el, 'evo-bottom', slot === undefined);
            view.el.style.setProperty('--evo-col', String(slot?.col ?? 1));
            view.el.style.setProperty('--evo-row', String(slot?.row ?? 1));
        });
        if (input.meId !== null) {
            this.hand.update(input);
        }
        placeChildren(this.field, [this.playersBox, this.attackLayer]);
        placeChildren(this.root, [
            this.field,
            ...(input.meId === null ? [] : [this.hand.el]),
        ]);
        if (measure) {
            this.layoutLinks();
            this.arrow.update(input.board.attack ?? null);
        }
    }

    // Called after every sync and on resize. Screen-only measuring, never rules.
    layoutLinks(): void {
        this.centerWhenWider();
        this.seats.values().forEach((seat) => seat.layoutLinks());
        this.arrow.relayout();
    }

    // Seats are centered in the field. The field grows and shrinks around its middle, so the view
    // moves by half of the change: what the player sees stays where it is. The first time, the view
    // goes to the middle of the field.
    private centerWhenWider(): void {
        const width = this.field.scrollWidth;
        if (width === this.lastFieldWidth) {
            return;
        }
        this.field.scrollLeft = this.lastFieldWidth === 0
            ? (width - this.field.clientWidth) / 2
            : this.field.scrollLeft + (width - this.lastFieldWidth) / 2;
        this.lastFieldWidth = width;
    }

    // The bottom seat is me. A spectator sees the first seat at the bottom.
    private static split(input: TableInput): { bottom: PlayerInfo | undefined; others: PlayerInfo[] } {
        const bottom = input.meId === null
            ? input.seats[0]
            : input.seats.find((p) => p.id === input.meId) ?? input.seats[input.seats.length - 1];
        return { bottom, others: input.seats.filter((p) => p !== bottom) };
    }
}
