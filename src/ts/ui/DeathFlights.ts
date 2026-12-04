import { ANIMATION_MS } from './AnimationTimings';
import { CardArt } from './CardArt';
import { Flight } from './CardFlights';
import { buildGhost, GhostLook, turnAngles } from './GhostCard';
import { Motion } from './Motion';

const CARD_RATIO = 1063 / 726;
const HIDDEN = 'evo-flight-hidden';
const NO_FLIGHT: Flight = { run: () => Promise.resolve() };

// One card of a dying animal, read before the scene changes.
interface Leaver {
    rect: DOMRect;
    // The animal card lies back side up. A trait or pairwise card lies front side up as a strip.
    type: string | null;
    face: FaceId;
    strip: boolean;
}

interface Pile {
    rect: DOMRect;
    count: HTMLElement;
    before: number;
}

// A dying animal: its cards turn back side up and fly to the owner's discard pile, the count on the
// pile grows card by card, and the neighbors slide together to close the gap.
// Use: `prepare` before the scene changes, then change the scene, then `await run()`.
// @see docs/spec/11-frontend.md ("Animations")
export class DeathFlights {
    constructor(
        private readonly root: HTMLElement,
        private readonly art: CardArt,
        private readonly motion: Motion,
    ) {
    }

    // `linkCardIds` are the pairwise cards on this animal (the caller knows the board, the screen does not).
    prepare(ownerId: number, animalId: number, linkCardIds: number[]): Flight {
        if (!this.motion.enabled()) {
            return NO_FLIGHT;
        }
        const card = this.root.querySelector<HTMLElement>(`.evo-animal[data-animal-id="${animalId}"]`);
        const stack = card?.closest<HTMLElement>('.evo-animal-stack') ?? null;
        const pile = this.pile(ownerId);
        if (card === null || stack === null || pile === null) {
            return NO_FLIGHT;
        }
        const leavers: Leaver[] = [];
        stack.querySelectorAll<HTMLElement>('.evo-trait').forEach((el) => leavers.push(this.leaver(el, true)));
        for (const id of linkCardIds) {
            const el = this.root.querySelector<HTMLElement>(`[data-link-card-id="${id}"]`);
            if (el !== null) {
                leavers.push(this.leaver(el, true));
            }
        }
        leavers.push({ rect: card.getBoundingClientRect(), type: null, face: 'top', strip: false });

        const neighbors = new Map<HTMLElement, DOMRect>();
        [...(stack.parentElement?.children ?? [])].forEach((el) => {
            if (el !== stack && el instanceof HTMLElement) {
                neighbors.set(el, el.getBoundingClientRect());
            }
        });
        const rowInner = stack.closest<HTMLElement>('.evo-row-inner');
        // The name label and the piles stand beside the animals in one centered group. They move too.
        stack.closest<HTMLElement>('.evo-player')?.querySelectorAll<HTMLElement>('.evo-piles, .evo-player-head').forEach((el) => {
            neighbors.set(el, el.getBoundingClientRect());
        });
        return { run: () => this.fly(ownerId, pile.before, leavers, neighbors, rowInner) };
    }

    private leaver(el: HTMLElement, strip: boolean): Leaver {
        return {
            rect: el.getBoundingClientRect(),
            type: el.dataset.zoomType ?? null,
            face: el.dataset.zoomFace === 'bottom' ? 'bottom' : 'top',
            strip,
        };
    }

    private pile(ownerId: number): Pile | null {
        const stack = this.root.querySelector<HTMLElement>(`[data-player-id="${ownerId}"] .evo-pile-discard .evo-pile-stack`);
        const count = stack?.querySelector<HTMLElement>('.evo-pile-count') ?? null;
        if (stack === null || count === null) {
            return null;
        }
        return { rect: stack.getBoundingClientRect(), count, before: Number(count.textContent) || 0 };
    }

    private async fly(
        ownerId: number,
        countBefore: number,
        leavers: Leaver[],
        neighbors: Map<HTMLElement, DOMRect>,
        rowInner: HTMLElement | null,
    ): Promise<void> {
        // Read where the pile is now: the group around it moved when the row got narrower.
        const pile = this.pile(ownerId);
        if (pile === null) {
            return;
        }
        pile.before = countBefore;
        // The scene already shows the final count. Show the old count again, then count up as cards land.
        const finalCount = pile.count.textContent ?? '';
        pile.count.textContent = String(pile.before);
        // Link lines are measured for the final row, so they stay hidden while the row closes up.
        const lines = rowInner === null ? [] : [...rowInner.querySelectorAll<HTMLElement>('.evo-lanes, .evo-link-lines')];
        lines.forEach((el) => el.classList.add(HIDDEN));
        try {
            let landed = 0;
            await Promise.all([
                this.slide(neighbors),
                ...leavers.map((leaver, i) => this.flyOne(leaver, pile, i).then(() => {
                    landed += 1;
                    pile.count.textContent = String(Math.min(pile.before + landed, Number(finalCount) || pile.before + landed));
                })),
            ]);
        } finally {
            pile.count.textContent = finalCount;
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

    private async flyOne(leaver: Leaver, pile: Pile, index: number): Promise<void> {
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
        const startHeight = leaver.strip ? leaver.rect.height : height;
        ghost.el.style.height = `${startHeight}px`;
        const [from, until] = turnAngles(look);
        const scale = pile.rect.width / width;
        const timing: KeyframeAnimationOptions = { duration: ANIMATION_MS.deathFlight, delay: index * ANIMATION_MS.deathStagger, easing: 'ease-in-out', fill: 'both' };
        this.motion.layer().appendChild(ghost.el);
        const animations: Animation[] = [
            ghost.el.animate([
                { transform: `translate(${leaver.rect.left}px, ${leaver.rect.top}px) scale(1)` },
                { transform: `translate(${pile.rect.left}px, ${pile.rect.top}px) scale(${scale})` },
            ], timing),
            ghost.inner.animate([{ transform: `rotateY(${from}deg)` }, { transform: `rotateY(${until}deg)` }], timing),
        ];
        if (leaver.strip) {
            animations.push(ghost.el.animate([{ height: `${startHeight}px` }, { height: `${height}px` }], timing));
            if (leaver.face === 'bottom') {
                animations.push(ghost.art.animate([{ transform: 'rotate(180deg)' }, { transform: 'rotate(0deg)' }], timing));
            }
        }
        try {
            await Promise.all(animations.map((a) => a.finished));
        } finally {
            ghost.el.remove();
        }
    }
}
