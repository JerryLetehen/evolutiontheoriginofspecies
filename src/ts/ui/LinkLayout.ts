/*
 * Where pairwise links go under a row of animals (docs/spec/11-frontend.md, Pairwise links).
 * Screen-only math, no DOM and no rules, so it can be tested on its own.
 */

export interface LinkSpan {
    cardId: number;
    animalA: number;
    animalB: number;
}

export interface LinkPlacement {
    /** 0 = the lane right under the animals. */
    lane: number;
}

export interface EntrySlot {
    /** 0-based place among the lines that enter this animal, left to right. */
    index: number;
    count: number;
}

export interface RowLayout {
    lanes: number;
    links: Map<number, LinkPlacement>;
    /** "cardId:animalId" => where the line of that link enters that animal. */
    entries: Map<string, EntrySlot>;
}

export function entryKey(cardId: number, animalId: number): string {
    return `${cardId}:${animalId}`;
}

/**
 * Lanes: each link, in the order played, takes the highest lane where its span does not overlap a link
 * already there. Spans that only touch at one animal may share a lane, because their lines enter that
 * animal at different points (left partners on the left side, right partners on the right).
 * Entry points: the lines into one animal are spread along its bottom edge, ordered by where the partner is.
 */
export function layoutRow(order: number[], links: LinkSpan[]): RowLayout {
    const place = new Map(order.map((id, i) => [id, i]));
    const span = (l: LinkSpan): [number, number] => {
        const a = place.get(l.animalA) ?? 0;
        const b = place.get(l.animalB) ?? 0;
        return a < b ? [a, b] : [b, a];
    };

    const lanes: Array<Array<[number, number]>> = [];
    const placed = new Map<number, LinkPlacement>();
    for (const link of links) {
        const [from, to] = span(link);
        let lane = lanes.findIndex((taken) => taken.every(([f, t]) => to <= f || from >= t));
        if (lane < 0) {
            lane = lanes.length;
            lanes.push([]);
        }
        lanes[lane].push([from, to]);
        placed.set(link.cardId, { lane });
    }

    const entries = new Map<string, EntrySlot>();
    for (const animalId of order) {
        const mine = links.filter((l) => l.animalA === animalId || l.animalB === animalId);
        const me = place.get(animalId) ?? 0;
        const partnerPlace = (l: LinkSpan): number => place.get(l.animalA === animalId ? l.animalB : l.animalA) ?? 0;
        const lane = (l: LinkSpan): number => placed.get(l.cardId)?.lane ?? 0;
        // Left partners on the left, right partners on the right. On each side the line of a deeper
        // lane enters farther from its partner, so it does not cross the horizontal of a shallower one.
        mine.sort((x, y) => {
            const xRight = partnerPlace(x) > me ? 1 : 0;
            const yRight = partnerPlace(y) > me ? 1 : 0;
            if (xRight !== yRight) {
                return xRight - yRight;
            }
            const byLane = xRight === 0 ? lane(x) - lane(y) : lane(y) - lane(x);
            return byLane || x.cardId - y.cardId;
        });
        mine.forEach((l, index) => entries.set(entryKey(l.cardId, animalId), { index, count: mine.length }));
    }

    return { lanes: lanes.length, links: placed, entries };
}
