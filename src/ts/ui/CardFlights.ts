import { ANIMATION_MS } from './AnimationTimings';
import { CardArt } from './CardArt';
import { buildGhost, GhostLook, turnAngles } from './GhostCard';
import { Motion } from './Motion';
import { TABLE_LAYOUT } from './TableLayout';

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
            ghost.el.animate([
                { transform: `translate(${source.rect.left}px, ${source.rect.top}px) scale(${scale})` },
                { transform: `translate(${to.left}px, ${to.top}px) scale(1)` },
            ], timing),
            ghost.inner.animate([
                { transform: `rotateY(${from}deg)` },
                { transform: `rotateY(${until}deg)` },
            ], timing),
        ];
        if (card.kind !== 'animal') {
            ghost.el.classList.add('evo-ghost-clipped');
            // The card ends tucked under the animal: only its strip stays visible.
            // A trait is a whole card under the animal: only its top strip shows. A pairwise card is a strip itself.
            const visible = card.kind === 'trait' ? height * TABLE_LAYOUT.traitVisibleShare : to.height;
            animations.push(ghost.el.animate([{ height: `${height}px` }, { height: `${visible}px` }], timing));
            if (card.face === 'bottom') {
                animations.push(ghost.art.animate([{ transform: 'rotate(0deg)' }, { transform: 'rotate(180deg)' }], timing));
            }
        }
        try {
            await Promise.all(animations.map((a) => a.finished));
        } finally {
            target.classList.remove(HIDDEN);
            ghost.el.remove();
        }
    }
}
