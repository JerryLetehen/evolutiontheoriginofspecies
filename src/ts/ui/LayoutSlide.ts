import { ANIMATION_MS } from './AnimationTimings';
import { EASING } from './Easings';
import { Motion } from './Motion';
import { logicalRect } from './Rects';

// The parts of the table that slide from their old place to their new one when the scene changes.
// A part is a unit with its own id, so it can be found again after the scene is rebuilt.
const TRACKED = [
    '.evo-player',
    '.evo-player-head',
    '.evo-piles',
    '.evo-animal-stack',
    '.evo-trait:not(.evo-link-strip)[data-trait-card-id]',
    '.evo-link-strip[data-link-card-id]',
    '.evo-center',
    '.evo-hand-area',
    '.evo-card[data-card-id]',
].join(',');

const HIDDEN = 'evo-flight-hidden';
// A move smaller than this (in px) is not worth an animation.
const MIN_MOVE = 0.5;

interface Spot {
    el: HTMLElement;
    rect: DOMRect;
}

interface Before {
    spots: Map<string, Spot>;
    height: number;
}

export interface Slide {
    play(): void;
}

const NO_SLIDE: Slide = { play: () => undefined };

// Everything on the table glides to its new place when the scene changes, so nothing jumps (owner, 2026-12-10).
// Use: `capture` before the scene changes, change the scene, then `play`. `play` only schedules the slide for the end
// of the current task. The flights read where their targets are during that task, so they read the final places.
// A part inside another moving part is moved by the difference only, so it is not moved twice.
// @see docs/spec/11-frontend.md ("Layout slide")
export class LayoutSlide {
    private running: Animation[] = [];
    private pending: Before | null = null;

    constructor(
        private readonly root: HTMLElement,
        private readonly motion: Motion,
    ) {
    }

    capture(): Slide {
        // Where things are now includes a slide that is still running: a new slide starts from there.
        const spots = this.measure();
        const height = logicalRect(this.root).height;
        this.running.forEach((a) => a.cancel());
        this.running = [];
        if (!this.motion.enabled()) {
            this.pending = null;
            return NO_SLIDE;
        }
        if (this.pending !== null) {
            // Two changes in one task: the slide starts from the first old places.
            return NO_SLIDE;
        }
        const before: Before = { spots, height };
        this.pending = before;
        return { play: () => queueMicrotask(() => this.run(before)) };
    }

    private measure(): Map<string, Spot> {
        const spots = new Map<string, Spot>();
        this.root.querySelectorAll<HTMLElement>(TRACKED).forEach((el) => {
            const key = LayoutSlide.keyOf(el);
            if (key !== null) {
                spots.set(key, { el, rect: logicalRect(el) });
            }
        });
        return spots;
    }

    private static keyOf(el: HTMLElement): string | null {
        const seat = el.closest<HTMLElement>('.evo-player')?.dataset.playerId;
        if (el.classList.contains('evo-player')) {
            return `player:${seat}`;
        }
        if (el.classList.contains('evo-player-head')) {
            return `head:${seat}`;
        }
        if (el.classList.contains('evo-piles')) {
            return `piles:${seat}`;
        }
        if (el.classList.contains('evo-animal-stack')) {
            const id = el.querySelector<HTMLElement>('.evo-animal')?.dataset.animalId;
            return id === undefined ? null : `animal:${id}`;
        }
        if (el.classList.contains('evo-link-strip')) {
            return `link:${el.dataset.linkCardId}`;
        }
        if (el.classList.contains('evo-trait')) {
            return `trait:${el.dataset.traitCardId}`;
        }
        if (el.classList.contains('evo-center')) {
            return 'center';
        }
        if (el.classList.contains('evo-hand-area')) {
            return 'hand';
        }
        return el.dataset.cardId === undefined ? null : `card:${el.dataset.cardId}`;
    }

    private run(before: Before): void {
        if (this.pending === before) {
            this.pending = null;
        }
        // A target that a flight hides lands by itself. Its animal stack stays where it is.
        const frozen = new Set<HTMLElement>();
        this.root.querySelectorAll<HTMLElement>(`.${HIDDEN}`).forEach((el) => {
            const stack = el.closest<HTMLElement>('.evo-animal-stack');
            if (stack !== null) {
                frozen.add(stack);
            }
        });
        const isFrozen = (el: HTMLElement): boolean => [...frozen].some((stack) => stack.contains(el));

        // The move of each part in screen units: where it was minus where it is.
        const moves = new Map<HTMLElement, { dx: number; dy: number }>();
        this.measure().forEach((now, key) => {
            const old = before.spots.get(key);
            if (old !== undefined && !isFrozen(now.el)) {
                moves.set(now.el, { dx: old.rect.left - now.rect.left, dy: old.rect.top - now.rect.top });
            }
        });

        const movedSeats = new Set<HTMLElement>();
        moves.forEach((move, el) => {
            // The part moves with its parent part already. It slides by the rest only.
            let own = move;
            for (let up = el.parentElement; up !== null; up = up.parentElement) {
                const parentMove = moves.get(up);
                if (parentMove !== undefined) {
                    own = { dx: move.dx - parentMove.dx, dy: move.dy - parentMove.dy };
                    break;
                }
            }
            if (Math.abs(own.dx) < MIN_MOVE && Math.abs(own.dy) < MIN_MOVE) {
                return;
            }
            // `add` keeps a transform that the style already has (a selected card is lifted).
            this.running.push(el.animate(
                [{ transform: `translate(${own.dx}px, ${own.dy}px)` }, { transform: 'translate(0px, 0px)' }],
                { duration: ANIMATION_MS.rowSlide, easing: EASING.rowSlide, composite: 'add' },
            ));
            const seat = el.closest<HTMLElement>('.evo-player');
            if (seat !== null && seat !== el) {
                movedSeats.add(seat);
            }
        });

        // The lines between pairwise cards are drawn for the final places. They fade in when the animals arrive.
        movedSeats.forEach((seat) => {
            seat.querySelectorAll<HTMLElement>('.evo-link-lines').forEach((lines) => {
                this.running.push(lines.animate(
                    [{ opacity: 0, offset: 0 }, { opacity: 0, offset: 0.7 }, { opacity: 1, offset: 1 }],
                    { duration: ANIMATION_MS.rowSlide, easing: 'linear' },
                ));
            });
        });

        // The table grows or shrinks smoothly, so the page below it does not jump.
        const height = logicalRect(this.root).height;
        if (before.spots.size > 0 && Math.abs(height - before.height) > MIN_MOVE) {
            this.running.push(this.root.animate(
                [{ height: `${before.height}px` }, { height: `${height}px` }],
                { duration: ANIMATION_MS.rowSlide, easing: EASING.rowSlide },
            ));
        }
    }
}
