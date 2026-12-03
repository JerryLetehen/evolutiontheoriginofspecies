// @see docs/spec/11-frontend.md

export interface LinkSpan {
    cardId: number;
    animalA: number;
    animalB: number;
}

export interface LinkPlacement {
    lane: number;
}

export interface EntrySlot {
    index: number;
    count: number;
}

export interface RowLayout {
    lanes: number;
    links: Map<number, LinkPlacement>;
    entries: Map<string, EntrySlot>;
}

export function entryKey(cardId: number, animalId: number): string {
    return `${cardId}:${animalId}`;
}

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
