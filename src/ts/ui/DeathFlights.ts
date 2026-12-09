import { ANIMATION_MS } from './AnimationTimings';
import { CardArt } from './CardArt';
import { Flight } from './CardFlights';
import { buildGhost, GhostLook, turnAngles } from './GhostCard';
import { Motion } from './Motion';
import { TABLE_LAYOUT } from './TableLayout';

const CARD_RATIO = 1063 / 726;
const HIDDEN = 'evo-flight-hidden';
const NO_FLIGHT: Flight = { run: () => Promise.resolve() };

// An animal that dies. `linkCardIds` are the pairwise cards on it (the caller knows the board).
export interface Death {
    ownerId: number;
    animalId: number;
    linkCardIds: number[];
}

// One card of a dying animal, read before the scene changes.
interface Leaver {
    rect: DOMRect;
    // How much of the card shows on the table (the top strip), in pixels.
    visibleHeight: number;
    // The animal card lies back side up. A trait or pairwise card lies front side up as a strip.
    type: string | null;
    face: FaceId;
    strip: boolean;
    // The animal card lies on its side (turned 90 degrees left).
    onSide?: boolean;
}

// What leaves one player's table, and the number on that player's discard pile before it.
interface Group {
    leavers: Leaver[];
    countBefore: number;
}

interface Pile {
    rect: DOMRect;
    count: HTMLElement;
}

// Dying animals (one, or a whole extinction at once): their cards turn back side up and fly to the
// owners' discard piles, the count on each pile grows card by card, and the animals that stay slide
// together to close the gaps.
// Use: `prepare` before the scene changes, then change the scene, then `await run()`.
// @see docs/spec/11-frontend.md ("Animations")
export class DeathFlights {
    constructor(
        private readonly root: HTMLElement,
        private readonly art: CardArt,
        private readonly motion: Motion,
    ) {
    }

    prepare(deaths: Death[]): Flight {
        if (!this.motion.enabled()) {
            return NO_FLIGHT;
        }
        const groups = new Map<number, Group>();
        const neighbors = new Map<HTMLElement, DOMRect>();
        const rows = new Set<HTMLElement>();
        const seenLinks = new Set<number>();
        for (const death of deaths) {
            const card = this.root.querySelector<HTMLElement>(`.evo-animal[data-animal-id="${death.animalId}"]`);
            const stack = card?.closest<HTMLElement>('.evo-animal-stack') ?? null;
            const pile = this.pile(death.ownerId);
            if (card === null || stack === null || pile === null) {
                continue;
            }
            const group = groups.get(death.ownerId) ?? { leavers: [], countBefore: Number(pile.count.textContent) || 0 };
            stack.querySelectorAll<HTMLElement>('.evo-trait').forEach((el) => group.leavers.push(this.leaver(el)));
            for (const id of death.linkCardIds) {
                // A pairwise card between two dying animals leaves once.
                if (seenLinks.has(id)) {
                    continue;
                }
                seenLinks.add(id);
                const el = this.root.querySelector<HTMLElement>(`[data-link-card-id="${id}"]`);
                if (el !== null) {
                    group.leavers.push(this.leaver(el));
                }
            }
            const cardRect = card.getBoundingClientRect();
            group.leavers.push({ rect: cardRect, visibleHeight: cardRect.height, type: null, face: 'top', strip: false, onSide: true });
            groups.set(death.ownerId, group);

            [...(stack.parentElement?.children ?? [])].forEach((el) => {
                if (el instanceof HTMLElement && !neighbors.has(el)) {
                    neighbors.set(el, el.getBoundingClientRect());
                }
            });
            // The name label and the piles stand beside the animals in one centered group. They move too.
            stack.closest<HTMLElement>('.evo-player')?.querySelectorAll<HTMLElement>('.evo-piles, .evo-player-head').forEach((el) => {
                neighbors.set(el, el.getBoundingClientRect());
            });
            const rowInner = stack.closest<HTMLElement>('.evo-row-inner');
            if (rowInner !== null) {
                rows.add(rowInner);
            }
        }
        if (groups.size === 0) {
            return NO_FLIGHT;
        }
        return { run: () => this.fly(groups, neighbors, rows) };
    }

    // One trait card of a living animal goes to the discard pile (Tail Loss). The trait cards of the animal
    // that stay slide to their new places.
    prepareDrop(ownerId: number, cardId: number): Flight {
        if (!this.motion.enabled()) {
            return NO_FLIGHT;
        }
        const el = this.root.querySelector<HTMLElement>(`.evo-trait:not(.evo-link-strip)[data-trait-card-id="${cardId}"]`);
        const stack = el?.closest<HTMLElement>('.evo-animal-stack') ?? null;
        const pile = this.pile(ownerId);
        if (el === null || stack === null || pile === null) {
            return NO_FLIGHT;
        }
        const group: Group = { leavers: [this.leaver(el)], countBefore: Number(pile.count.textContent) || 0 };
        const neighbors = new Map<HTMLElement, DOMRect>();
        stack.querySelectorAll<HTMLElement>('.evo-trait').forEach((other) => {
            if (other !== el) {
                neighbors.set(other, other.getBoundingClientRect());
            }
        });
        return { run: () => this.fly(new Map([[ownerId, group]]), neighbors, new Set()) };
    }

    private leaver(el: HTMLElement): Leaver {
        const rect = el.getBoundingClientRect();
        // A trait is a whole card under the animal: only its top strip shows. A pairwise card is a strip itself.
        const visible = el.classList.contains('evo-link-strip') ? rect.height : rect.width * CARD_RATIO * TABLE_LAYOUT.traitVisibleShare;
        return {
            rect,
            visibleHeight: visible,
            type: el.dataset.zoomType ?? null,
            face: el.dataset.zoomFace === 'bottom' ? 'bottom' : 'top',
            strip: true,
        };
    }

    private pile(ownerId: number): Pile | null {
        const stack = this.root.querySelector<HTMLElement>(`[data-player-id="${ownerId}"] .evo-pile-discard .evo-pile-stack`);
        const count = stack?.querySelector<HTMLElement>('.evo-pile-count') ?? null;
        return stack === null || count === null ? null : { rect: stack.getBoundingClientRect(), count };
    }

    private async fly(groups: Map<number, Group>, neighbors: Map<HTMLElement, DOMRect>, rows: Set<HTMLElement>): Promise<void> {
        // Link lines are measured for the final rows, so they stay hidden while the rows close up.
        const lines = [...rows].flatMap((row) => [...row.querySelectorAll<HTMLElement>('.evo-lanes, .evo-link-lines')]);
        lines.forEach((el) => el.classList.add(HIDDEN));
        // Read where the piles are NOW, before the slide starts. The group around a pile moved when the row
        // got narrower, and the slide moves it from its old place to this one. A pile read after the slide
        // started would be read at its old place (the start of the slide), and the cards would miss it.
        const piles = new Map<number, Pile | null>();
        groups.forEach((_group, ownerId) => piles.set(ownerId, this.pile(ownerId)));
        const finals = new Map<HTMLElement, string>();
        const flights: Promise<unknown>[] = [this.slide(neighbors)];
        groups.forEach((group, ownerId) => {
            const pile = piles.get(ownerId) ?? null;
            if (pile === null) {
                return;
            }
            // The scene already shows the final count. Show the old count again, then count up as cards land.
            const finalCount = pile.count.textContent ?? '';
            finals.set(pile.count, finalCount);
            pile.count.textContent = String(group.countBefore);
            const step = Math.min(ANIMATION_MS.deathStagger, ANIMATION_MS.deathStaggerTotal / group.leavers.length);
            let landed = 0;
            group.leavers.forEach((leaver, i) => {
                flights.push(this.flyOne(leaver, pile, i * step).then(() => {
                    landed += 1;
                    pile.count.textContent = String(Math.min(group.countBefore + landed, Number(finalCount) || group.countBefore + landed));
                }));
            });
        });
        try {
            await Promise.all(flights);
        } finally {
            finals.forEach((text, count) => {
                count.textContent = text;
            });
            lines.forEach((el) => el.classList.remove(HIDDEN));
        }
    }

    // The animals that stay move smoothly from their old place to their new one.
    private async slide(neighbors: Map<HTMLElement, DOMRect>): Promise<void> {
        const moves: Promise<unknown>[] = [];
        neighbors.forEach((before, el) => {
            if (!el.isConnected) {
                return;
            }
            const now = el.getBoundingClientRect();
            const dx = before.left - now.left;
            const dy = before.top - now.top;
            if (Math.abs(dx) > 0.5 || Math.abs(dy) > 0.5) {
                moves.push(el.animate(
                    [{ transform: `translate(${dx}px, ${dy}px)` }, { transform: 'none' }],
                    { duration: ANIMATION_MS.rowSlide, easing: 'ease-in-out' },
                ).finished);
            }
        });
        await Promise.all(moves);
    }

    // The animal card starts on its side (turned 90 degrees left, as wide as an upright card) and turns upright.
    private sideKeyframes(from: DOMRect, to: DOMRect, width: number, height: number, scale: number): Keyframe[] {
        const center = (r: DOMRect): [number, number] => [r.left + r.width / 2 - width / 2, r.top + r.height / 2 - height / 2];
        const [fx, fy] = center(from);
        const [tx, ty] = center(to);
        return [
            { transformOrigin: '50% 50%', transform: `translate(${fx}px, ${fy}px) rotate(-90deg) scale(${width / height})` },
            { transformOrigin: '50% 50%', transform: `translate(${tx}px, ${ty}px) rotate(0deg) scale(${scale})` },
        ];
    }

    private async flyOne(leaver: Leaver, pile: Pile, delay: number): Promise<void> {
        const width = leaver.rect.width;
        const height = width * CARD_RATIO;
        const look: GhostLook = {
            frontUrl: leaver.type === null ? null : this.art.front(leaver.type),
            backUrl: this.art.back(),
            // A strip shows its front. It turns over on the way. The animal is a back side already.
            startFace: leaver.strip ? 'front' : 'back',
            flip: leaver.strip,
            bottom: leaver.face === 'bottom',
        };
        const ghost = buildGhost(look, width, height);
        const startHeight = leaver.onSide === true ? height : leaver.visibleHeight;
        ghost.el.style.height = `${startHeight}px`;
        const [from, until] = turnAngles(look);
        const scale = pile.rect.width / width;
        const timing: KeyframeAnimationOptions = { duration: ANIMATION_MS.deathFlight, delay, easing: 'ease-in-out', fill: 'both' };
        this.motion.layer().appendChild(ghost.el);
        const animations: Animation[] = [
            ghost.el.animate(leaver.onSide === true ? this.sideKeyframes(leaver.rect, pile.rect, width, height, scale) : [
                { transform: `translate(${leaver.rect.left}px, ${leaver.rect.top}px) scale(1)` },
                { transform: `translate(${pile.rect.left}px, ${pile.rect.top}px) scale(${scale})` },
            ], timing),
            ghost.inner.animate([{ transform: `rotateY(${from}deg)` }, { transform: `rotateY(${until}deg)` }], timing),
        ];
        if (startHeight < height - 0.5) {
            // A strip, or the animal card (it lies on its side, shorter than an upright card): cut at the start.
            ghost.el.classList.add('evo-ghost-clipped');
            animations.push(ghost.el.animate([{ height: `${startHeight}px` }, { height: `${height}px` }], timing));
        }
        if (leaver.strip && leaver.face === 'bottom') {
            animations.push(ghost.art.animate([{ transform: 'rotate(180deg)' }, { transform: 'rotate(0deg)' }], timing));
        }
        try {
            await Promise.all(animations.map((a) => a.finished));
        } finally {
            ghost.el.remove();
        }
    }
}
