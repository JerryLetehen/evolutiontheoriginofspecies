import { ANIMATION_MS } from './AnimationTimings';
import { EASING } from './Easings';
import { logicalRect } from './Rects';
import { create } from './dom';
import { Motion } from './Motion';

export interface Attack {
    attackerId: number;
    targetId: number;
}

interface Geometry {
    transform: string;
    width: number;
}

// The arrow is this tall. Its left end is the middle of the attacker card, so it turns around that point.
const HEIGHT = 36;
// The tip stops this far before the middle of the target card, so the head is easy to see on the card.
const TIP_BACKOFF = 40;
const MIN_LENGTH = 24;

// A red arrow from the animal that attacks to the animal it attacks. It stays while the defender decides,
// swings to a new target when the attack is redirected, and fades when the attack is over.
// It lives in an overlay inside the scrolling field, so it moves with the field.
// @see docs/spec/12-implementation-plan.md (slice 16)
export class AttackArrow {
    private el: HTMLElement | null = null;
    private current: Attack | null = null;
    private geometry: Geometry | null = null;
    private pending: Promise<unknown> = Promise.resolve();
    // When the arrow was fully drawn, so a following step can wait until it has been seen long enough.
    private shownAt = 0;

    constructor(
        private readonly overlay: HTMLElement,
        private readonly field: HTMLElement,
        private readonly motion: Motion,
    ) {
    }

    // Makes the arrow match the attack. Call after the table changed and its animals are in place.
    update(attack: Attack | null): void {
        if (attack === null) {
            this.leave();
            return;
        }
        const geometry = this.measure(attack);
        if (geometry === null) {
            return;
        }
        const el = this.el;
        if (el === null) {
            this.appear(attack, geometry);
        } else if (this.current !== null && this.current.attackerId === attack.attackerId && this.current.targetId === attack.targetId) {
            this.place(el, geometry);
        } else {
            this.retarget(el, geometry);
        }
        this.current = attack;
    }

    // Draws it again at the same places (the table was resized or scrolled into a new layout).
    relayout(): void {
        if (this.el === null || this.current === null) {
            return;
        }
        const geometry = this.measure(this.current);
        if (geometry !== null) {
            this.place(this.el, geometry);
        }
    }

    // Resolves when the arrow has finished its last movement.
    settled(): Promise<unknown> {
        return this.pending;
    }

    // Resolves when the arrow has been fully visible for `attackHold`. At once when there is no arrow.
    async hold(): Promise<void> {
        await this.pending;
        if (this.el === null || !this.motion.enabled()) {
            return;
        }
        const wait = this.shownAt + ANIMATION_MS.attackHold - performance.now();
        if (wait > 0) {
            await this.motion.wait(wait);
        }
    }

    private appear(attack: Attack, geometry: Geometry): void {
        const el = create('div', 'evo-attack-arrow');
        el.appendChild(create('div', 'evo-attack-shaft'));
        el.appendChild(create('div', 'evo-attack-head'));
        el.setAttribute('aria-hidden', 'true');
        this.place(el, geometry);
        this.overlay.appendChild(el);
        this.el = el;
        this.current = attack;
        if (!this.motion.enabled()) {
            return;
        }
        this.pending = el.animate(
            [{ clipPath: 'inset(0 100% 0 0)' }, { clipPath: 'inset(0 0 0 0)' }],
            { duration: ANIMATION_MS.attackDraw, easing: EASING.attackDraw },
        ).finished.then(() => {
            this.shownAt = performance.now();
        });
    }

    private retarget(el: HTMLElement, geometry: Geometry): void {
        const from = this.geometry;
        this.place(el, geometry);
        if (from === null || !this.motion.enabled()) {
            return;
        }
        this.pending = el.animate(
            [
                { transform: from.transform, width: `${from.width}px` },
                { transform: geometry.transform, width: `${geometry.width}px` },
            ],
            { duration: ANIMATION_MS.attackRetarget, easing: EASING.attackRetarget },
        ).finished;
    }

    private leave(): void {
        const el = this.el;
        this.el = null;
        this.current = null;
        this.geometry = null;
        if (el === null) {
            return;
        }
        if (!this.motion.enabled()) {
            el.remove();
            return;
        }
        this.pending = el.animate([{ opacity: 1 }, { opacity: 0 }], { duration: ANIMATION_MS.attackFade, fill: 'forwards' })
            .finished.finally(() => el.remove());
    }

    private place(el: HTMLElement, geometry: Geometry): void {
        el.style.transform = geometry.transform;
        el.style.width = `${geometry.width}px`;
        this.geometry = geometry;
    }

    // From the middle of the attacker card to just before the middle of the target card,
    // in the coordinates of the scrolling field.
    private measure(attack: Attack): Geometry | null {
        const from = this.center(attack.attackerId);
        const to = this.center(attack.targetId);
        if (from === null || to === null) {
            return null;
        }
        const dx = to.x - from.x;
        const dy = to.y - from.y;
        const distance = Math.hypot(dx, dy);
        const angle = (Math.atan2(dy, dx) * 180) / Math.PI;
        return {
            transform: `translate(${from.x}px, ${from.y - HEIGHT / 2}px) rotate(${angle}deg)`,
            width: Math.max(MIN_LENGTH, distance - TIP_BACKOFF),
        };
    }

    private center(animalId: number): { x: number; y: number } | null {
        const card = this.field.querySelector<HTMLElement>(`.evo-animal[data-animal-id="${animalId}"]`);
        if (card === null) {
            return null;
        }
        const base = logicalRect(this.field);
        const rect = logicalRect(card);
        return {
            x: rect.left + rect.width / 2 - base.left + this.field.scrollLeft,
            y: rect.top + rect.height / 2 - base.top + this.field.scrollTop,
        };
    }
}
