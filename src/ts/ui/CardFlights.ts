import { ANIMATION_MS } from './AnimationTimings';
import { EASING } from './Easings';
import { CardArt } from './CardArt';
import { buildGhost, cutAnimations, GhostLook, turnAngles } from './GhostCard';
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
        // The animal and its trait cards move when the trait is added (the animal gets taller). Their old places are
        // read now, before the scene changes, so the copies in the flight layer can slide like the originals.
        const before = card.kind === 'trait' ? this.placesOfStacks() : new Map<string, DOMRect>();
        return { run: () => this.fly(card, source, before) };
    }

    private placesOfStacks(): Map<string, DOMRect> {
        const places = new Map<string, DOMRect>();
        this.root.querySelectorAll<HTMLElement>('.evo-animal[data-animal-id], .evo-trait[data-trait-card-id]').forEach((el) => {
            places.set(CardFlights.keyOf(el), el.getBoundingClientRect());
        });
        return places;
    }

    private static keyOf(el: HTMLElement): string {
        return el.dataset.animalId !== undefined ? `animal:${el.dataset.animalId}` : `trait:${el.dataset.traitCardId}`;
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

    // Keyframes of the ghost box: move, rotate and scale together, from the start to the end, around the center of the card.
    // The animal ends on its side (turned 90 degrees left, as wide as an upright card). A bottom trait ends turned 180
    // degrees, so its bottom trait is at the top. Other cards do not turn.
    private path(card: PlayedCard, from: DOMRect, to: DOMRect, width: number, height: number, scale: number): Keyframe[] {
        const onSide = card.kind === 'animal';
        // The animal box is its own end shape. A trait or pairwise box is a strip of the full card: the full card
        // lies at the top of that box, and the cut hides the rest.
        const toCenterY = onSide ? to.top + to.height / 2 : to.top + height / 2;
        const [fx, fy] = [from.left + from.width / 2 - width / 2, from.top + from.height / 2 - height / 2];
        const [tx, ty] = [to.left + width / 2 - width / 2, toCenterY - height / 2];
        const angle = onSide ? -90 : (card.face === 'bottom' ? 180 : 0);
        const endScale = onSide ? width / height : 1;
        return [
            { transformOrigin: '50% 50%', transform: `translate(${fx}px, ${fy}px) rotate(0deg) scale(${scale})` },
            { transformOrigin: '50% 50%', transform: `translate(${tx}px, ${ty}px) rotate(${angle}deg) scale(${endScale})` },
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

    private async fly(
        card: PlayedCard,
        source: { rect: DOMRect; type: string | null; mine: boolean },
        before: Map<string, DOMRect>,
    ): Promise<void> {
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
        const timing: KeyframeAnimationOptions = { duration: ANIMATION_MS.cardFlight, easing: EASING.cardFlight, fill: 'forwards' };
        const animations: Animation[] = [
            ghost.el.animate(this.path(card, source.rect, to, width, height, scale), timing),
            ghost.inner.animate([
                { transform: `rotateY(${from}deg)` },
                { transform: `rotateY(${until}deg)` },
            ], timing),
        ];
        // A pairwise card is a strip in its lane. A trait ends as a strip under a shorter animal card (cut in the last
        // 40%). The card is turned 180 degrees at the end when it is a bottom trait, so the strip is the bottom of the
        // card picture: the cut comes from the top edge then.
        const turned = card.face === 'bottom';
        if (card.kind === 'link') {
            animations.push(...cutAnimations(ghost, height, height, to.height, timing, 0, turned));
        }
        if (card.kind === 'trait') {
            animations.push(...cutAnimations(ghost, height, height, to.height, timing, 0.6, turned));
        }
        // A trait card flies as a whole card and lands under the animal (and under its older trait cards).
        // The originals under the copies are hidden too. Their seat may slide (the first trait makes the animal
        // move a little), and a moving original next to a standing copy looks like a second animal card.
        const covered = card.kind === 'trait' ? this.coveredOf(target) : [];
        const covers = covered.map((el) => this.copyOf(el));
        // The copies show the animal and its older traits. They slide from the old place to the new one, as the hidden
        // originals do, so the animal does not jump when the trait makes it move.
        covered.forEach((el, i) => {
            const old = before.get(CardFlights.keyOf(el));
            const now = el.getBoundingClientRect();
            if (old !== undefined && (Math.abs(old.left - now.left) >= 0.5 || Math.abs(old.top - now.top) >= 0.5)) {
                animations.push(covers[i].animate(
                    [{ transform: `translate(${old.left - now.left}px, ${old.top - now.top}px)` }, { transform: 'translate(0px, 0px)' }],
                    { duration: ANIMATION_MS.rowSlide, easing: EASING.rowSlide, fill: 'backwards' },
                ));
            }
        });
        covered.forEach((el) => el.classList.add(HIDDEN));
        covers.forEach((el) => this.motion.layer().appendChild(el));
        try {
            await Promise.all(animations.map((a) => a.finished));
        } finally {
            target.classList.remove(HIDDEN);
            covered.forEach((el) => el.classList.remove(HIDDEN));
            ghost.el.remove();
            covers.forEach((el) => el.remove());
        }
    }

    // The flying card lies in a layer above the whole page, but a trait card must go UNDER its animal. So the
    // cards that will lie above it (the animal and the older trait cards of the animal) are copied into the
    // layer, on top of the flying card, exactly over the originals. The copies look the same as the originals,
    // so the player sees the card slide in under them. They are removed when the flight ends.
    private coveredOf(target: HTMLElement): HTMLElement[] {
        const stack = target.closest<HTMLElement>('.evo-animal-stack');
        if (stack === null) {
            return [];
        }
        const zOf = (el: HTMLElement): number => Number(getComputedStyle(el).zIndex) || 0;
        return [...stack.querySelectorAll<HTMLElement>('.evo-trait, .evo-animal')]
            .filter((el) => el !== target && zOf(el) > zOf(target));
    }

    private copyOf(el: HTMLElement): HTMLElement {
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
        copy.style.zIndex = String(Number(getComputedStyle(el).zIndex) || 0);
        copy.style.pointerEvents = 'none';
        return copy;
    }
}
