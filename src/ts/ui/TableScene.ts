import { CardArt } from './CardArt';
import { create, placeChildren, ViewList } from './dom';
import { HandView } from './HandView';
import { InfoView } from './InfoView';
import { SeatView } from './SeatView';
import { LINK_COLORS, LINK_DEFAULT_COLOR } from './TableFormat';
import { PlayerInfo, TableInput } from './TableTypes';

const SVG_NS = 'http://www.w3.org/2000/svg';

// The table as a scene that lives for the whole game. `sync` moves it to the new state:
// it creates what is new, updates what stays, and removes what is gone.
// @see docs/spec/11-frontend.md
export class TableScene {
    private readonly defs = TableScene.arrowDefs();
    private readonly info = new InfoView();
    private readonly playersBox = create('div', 'evo-players');
    private readonly seats: ViewList<SeatView>;
    private readonly hand: HandView;

    constructor(
        private readonly root: HTMLElement,
        art: CardArt,
    ) {
        this.seats = new ViewList<SeatView>(this.playersBox, () => new SeatView(art));
        this.hand = new HandView(art);
    }

    // `measure` is false only for the drift check, which builds a scene that is not in the page.
    sync(input: TableInput, measure = true): void {
        this.info.update(input.board);
        this.seats.sync(input.seats, (p: PlayerInfo) => `seat:${p.id}`, (view, p) => view.update(input, p));
        if (input.meId !== null) {
            this.hand.update(input);
        }
        placeChildren(this.root, [
            this.defs, this.info.el, this.playersBox,
            ...(input.meId === null ? [] : [this.hand.el]),
        ]);
        if (measure) {
            this.layoutLinks();
        }
    }

    layoutLinks(): void {
        this.seats.values().forEach((seat) => seat.layoutLinks());
    }

    private static arrowDefs(): SVGSVGElement {
        const svg = document.createElementNS(SVG_NS, 'svg');
        svg.setAttribute('class', 'evo-arrow-defs');
        svg.setAttribute('width', '0');
        svg.setAttribute('height', '0');
        svg.setAttribute('aria-hidden', 'true');
        const defs = document.createElementNS(SVG_NS, 'defs');
        const colors = [...Object.entries(LINK_COLORS), ['default', LINK_DEFAULT_COLOR]];
        for (const [id, color] of colors) {
            const marker = document.createElementNS(SVG_NS, 'marker');
            marker.setAttribute('id', `evo-arrow-${id}`);
            marker.setAttribute('viewBox', '0 0 10 10');
            marker.setAttribute('refX', '8');
            marker.setAttribute('refY', '5');
            marker.setAttribute('markerWidth', '4');
            marker.setAttribute('markerHeight', '4');
            marker.setAttribute('orient', 'auto-start-reverse');
            const path = document.createElementNS(SVG_NS, 'path');
            path.setAttribute('d', 'M0,0 L10,5 L0,10 z');
            path.setAttribute('fill', color);
            marker.appendChild(path);
            defs.appendChild(marker);
        }
        svg.appendChild(defs);
        return svg;
    }
}
