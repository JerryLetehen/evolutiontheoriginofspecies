import { ANIMATION_MS } from './AnimationTimings';
import { CardArt } from './CardArt';
import { buildGhost, GhostLook, turnAngles } from './GhostCard';
import { Motion } from './Motion';

// Photo of the table's card shape (art is 726 x 1063 px).
const CARD_RATIO = 1063 / 726;
const HIDDEN = 'evo-flight-hidden';

export type PlayedKind = 'animal' | 'trait' | 'link';

export interface PlayedCard {
    kind: PlayedKind;
    playerId: number;
    cardId: number;
    // Needed for a card from a hidden hand (my own card is read from my hand).
    cardType?: string;
    face?: FaceId;
}

export interface Flight {
    run(): Promise<void>;
}

const NO_FLIGHT: Flight = { run: () => Promise.resolve() };

// A played card flies from my hand card, or from the other player's hand pile, to where it lands.
// Use: `prepare` before the scene changes, then change the scene, then `await run()`.
// @see docs/spec/11-frontend.md ("Animations")
export class CardFlights {
    constructor(
        private readonly root: HTMLElement,
        private readonly art: CardArt,
        private readonly motion: Motion,
        private readonly meId: number | null,
    ) {
    }

    prepare(card: PlayedCard): Flight {
        if (!this.motion.enabled()) {
            return NO_FLIGHT;
        }
        const source = this.source(card);
        if (source === null) {
            return NO_FLIGHT;
        }
        return { run: () => this.fly(card, source) };
    }

    // Where the card starts, read before the scene changes (my hand card is removed by the change).
    private source(card: PlayedCard): { rect: DOMRect; type: string | null; mine: boolean } | null {
        if (card.playerId === this.meId) {
            const el = this.root.querySelector<HTMLElement>(`.evo-card[data-card-id="${card.cardId}"]`);
            return el === null ? null : { rect: el.getBoundingClientRect(), type: el.dataset.zoomType ?? null, mine: true };
        }
        const pile = this.root.querySelector<HTMLElement>(`[data-player-id="${card.playerId}"] .evo-pile-hand .evo-pile-stack`);
        return pile === null ? null : { rect: pile.getBoundingClientRect(), type: card.cardType ?? null, mine: false };
    }

    // Keyframes of the ghost box. The animal ends on its side: it turns 90 degrees left around its center and
    // shrinks until it is as wide as an upright card (same as the CSS of .evo-animal). Other cards just move.
    private path(onSide: boolean, from: DOMRect, to: DOMRect, width: number, height: number, scale: number): Keyframe[] {
        if (!onSide) {
            return [
                { transform: `translate(${from.left}px, ${from.top}px) scale(${scale})` },
                { transform: `translate(${to.left}px, ${to.top}px) scale(1)` },
            ];
        }
        const center = (r: DOMRect): [number, number] => [r.left + r.width / 2 - width / 2, r.top + r.height / 2 - height / 2];
        const [fx, fy] = center(from);
        const [tx, ty] = center(to);
        return [
            { transformOrigin: '50% 50%', transform: `translate(${fx}px, ${fy}px) rotate(0deg) scale(${scale})` },
            { transformOrigin: '50% 50%', transform: `translate(${tx}px, ${ty}px) rotate(-90deg) scale(${width / height})` },
        ];
    }

    private target(card: PlayedCard): HTMLElement | null {
        const selector = card.kind === 'animal'
            ? `.evo-animal[data-animal-id="${card.cardId}"]`
            : `[data-trait-card-id="${card.cardId}"]`;
        return this.root.querySelector<HTMLElement>(selector);
    }

    private look(card: PlayedCard, type: string | null, mine: boolean): GhostLook {
        const back = this.art.back();
        const front = type === null ? null : this.art.front(type);
        if (card.kind === 'animal') {
            // The animal lies back side up. My card turns over on the way. A hidden card is a back already.
            return { frontUrl: front, backUrl: back, startFace: mine ? 'front' : 'back', flip: mine, bottom: false };
        }
        // A trait lies front side up. A hidden card turns over on the way.
        return { frontUrl: front, backUrl: back, startFace: mine ? 'front' : 'back', flip: !mine, bottom: card.face === 'bottom' };
    }

    private async fly(card: PlayedCard, source: { rect: DOMRect; type: string | null; mine: boolean }): Promise<void> {
        const target = this.target(card);
        if (target === null) {
            return;
        }
        const to = target.getBoundingClientRect();
        const width = to.width;
        const height = width * CARD_RATIO;
        const ghost = buildGhost(this.look(card, source.type, source.mine), width, height);
        const [from, until] = turnAngles(this.look(card, source.type, source.mine));
        const scale = source.rect.width / width;

        target.classList.add(HIDDEN);
        this.motion.layer().appendChild(ghost.el);
        const timing: KeyframeAnimationOptions = { duration: ANIMATION_MS.cardFlight, easing: 'ease-in-out', fill: 'forwards' };
        const animations: Animation[] = [
            ghost.el.animate(this.path(card.kind === 'animal', source.rect, to, width, height, scale), timing),
            ghost.inner.animate([
                { transform: `rotateY(${from}deg)` },
                { transform: `rotateY(${until}deg)` },
            ], timing),
        ];
        if (card.kind === 'link') {
            // A pairwise card is a strip in its lane: the flying card is cut down to the strip on the way.
            ghost.el.classList.add('evo-ghost-clipped');
            animations.push(ghost.el.animate([{ height: `${height}px` }, { height: `${to.height}px` }], timing));
        }
        if (card.kind === 'trait') {
            // The trait ends as a strip under a shorter animal card. The outer box is cut down in the last part of
            // the flight. The picture inside keeps its full size (a bottom trait turns it around its center).
            ghost.el.classList.add('evo-ghost-clipped');
            ghost.inner.style.bottom = 'auto';
            ghost.inner.style.height = `${height}px`;
            animations.push(ghost.el.animate([
                { height: `${height}px`, offset: 0 },
                { height: `${height}px`, offset: 0.6 },
                { height: `${to.height}px`, offset: 1 },
            ], timing));
        }
        if (card.kind !== 'animal' && card.face === 'bottom') {
            animations.push(ghost.art.animate([{ transform: 'rotate(0deg)' }, { transform: 'rotate(180deg)' }], timing));
        }
        // A trait card flies as a whole card and lands under the animal (and under its older trait cards).
        const covers = card.kind === 'trait' ? this.coversOf(target) : [];
        covers.forEach((el) => this.motion.layer().appendChild(el));
        try {
            await Promise.all(animations.map((a) => a.finished));
        } finally {
            target.classList.remove(HIDDEN);
            ghost.el.remove();
            covers.forEach((el) => el.remove());
        }
    }

    // The flying card lies in a layer above the whole page, but a trait card must go UNDER its animal. So the
    // cards that will lie above it (the animal and the older trait cards of the animal) are copied into the
    // layer, on top of the flying card, exactly over the originals. The copies look the same as the originals,
    // so the player sees the card slide in under them. They are removed when the flight ends.
    private coversOf(target: HTMLElement): HTMLElement[] {
        const stack = target.closest<HTMLElement>('.evo-animal-stack');
        if (stack === null) {
            return [];
        }
        const zOf = (el: HTMLElement): number => Number(getComputedStyle(el).zIndex) || 0;
        const above = [...stack.querySelectorAll<HTMLElement>('.evo-trait, .evo-animal')]
            .filter((el) => el !== target && zOf(el) > zOf(target));
        return above.map((el) => {
            const rect = el.getBoundingClientRect();
            const copy = el.cloneNode(true) as HTMLElement;
            copy.classList.remove(HIDDEN);
            copy.style.position = 'absolute';
            copy.style.margin = '0';
            copy.style.transform = 'none';
            copy.style.left = `${rect.left}px`;
            copy.style.top = `${rect.top}px`;
            copy.style.width = `${rect.width}px`;
            copy.style.height = `${rect.height}px`;
            copy.style.zIndex = String(zOf(el));
            copy.style.pointerEvents = 'none';
            return copy;
        });
    }
}
