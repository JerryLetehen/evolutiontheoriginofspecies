import { ANIMATION_MS } from './AnimationTimings';
import { EASING } from './Easings';
import { CardArt } from './CardArt';
import { buildGhost, GhostLook, turnAngles } from './GhostCard';
import { Motion } from './Motion';

const CARD_RATIO = 1063 / 726;
const HIDDEN = 'evo-flight-hidden';

// What is read before the scene changes.
export interface Deal {
    playerId: number;
    deck: DOMRect;
    // My hand cards that are already there, so the new ones can be found afterwards.
    handBefore: Set<HTMLElement>;
    // The number shown on the other player's hand pile before the change.
    pileBefore: number;
}

// Dealing is one action: the cards of every player leave the deck at the same time. My cards fly to
// my hand and turn face up. The cards of the other players fly face down to their hand piles.
// The deck number and the hand pile numbers change as the cards land.
// Use: `prepare` before the scene changes, change the scene, then `start` (it does not wait).
// Other notifications wait for `settled()`, so the screen never runs ahead of the flights.
// @see docs/spec/12-implementation-plan.md (slice 15)
export class DealFlights {
    private readonly pending = new Set<Promise<void>>();
    private running = 0;
    private deckShown = 0;
    private deckFinal = 0;

    constructor(
        private readonly root: HTMLElement,
        private readonly art: CardArt,
        private readonly motion: Motion,
        private readonly meId: number | null,
    ) {
    }

    prepare(playerId: number): Deal | null {
        if (!this.motion.enabled()) {
            return null;
        }
        const deck = this.deckStack();
        if (deck === null) {
            return null;
        }
        if (this.running === 0) {
            this.deckShown = Number(this.deckCount()?.textContent) || 0;
        }
        return {
            playerId,
            deck: deck.getBoundingClientRect(),
            handBefore: new Set(this.handCards()),
            pileBefore: Number(this.pileCount(playerId)?.textContent) || 0,
        };
    }

    // Starts the flights and returns at once. `finalDeck` and `finalHand` are the counts after the deal.
    start(deal: Deal | null, finalDeck: number, finalHand: number): void {
        if (deal === null) {
            return;
        }
        this.running += 1;
        this.deckFinal = finalDeck;
        const run = this.fly(deal, finalHand).finally(() => {
            this.running -= 1;
            this.pending.delete(run);
            if (this.running === 0) {
                this.writeDeck(this.deckFinal);
            }
        });
        this.pending.add(run);
    }

    // Resolves when every deal flight is over.
    async settled(): Promise<void> {
        while (this.pending.size > 0) {
            await Promise.all([...this.pending]);
        }
    }

    private async fly(deal: Deal, finalHand: number): Promise<void> {
        const mine = deal.playerId === this.meId;
        const targets = mine
            ? this.handCards().filter((el) => !deal.handBefore.has(el))
            : this.pileCards(deal.playerId, finalHand - deal.pileBefore);
        // The scene already shows the final numbers. Show the old numbers again, count up as cards land.
        this.writeDeck(this.deckShown);
        const pileCount = this.pileCount(deal.playerId);
        if (!mine && pileCount !== null) {
            pileCount.textContent = String(deal.pileBefore);
        }
        if (mine) {
            targets.forEach((el) => el.classList.add(HIDDEN));
        }
        let landed = 0;
        try {
            await Promise.all(targets.map(async (target, i) => {
                await this.motion.wait(i * ANIMATION_MS.dealGap);
                await this.flyOne(deal, target, mine);
                landed += 1;
                target.classList.remove(HIDDEN);
                this.deckShown = Math.max(this.deckFinal, this.deckShown - 1);
                this.writeDeck(this.deckShown);
                if (!mine && pileCount !== null) {
                    pileCount.textContent = String(Math.min(finalHand, deal.pileBefore + landed));
                }
            }));
        } finally {
            targets.forEach((el) => el.classList.remove(HIDDEN));
            if (!mine && pileCount !== null) {
                pileCount.textContent = String(finalHand);
            }
        }
    }

    // One target per new card: my new hand card, or (for another player) the hand pile once per card.
    private pileCards(playerId: number, count: number): HTMLElement[] {
        const pile = this.root.querySelector<HTMLElement>(`[data-player-id="${playerId}"] .evo-pile-hand .evo-pile-stack`);
        return pile === null ? [] : Array.from({ length: Math.max(0, count) }, () => pile);
    }

    private async flyOne(deal: Deal, target: HTMLElement, mine: boolean): Promise<void> {
        const to = target.getBoundingClientRect();
        const width = to.width;
        const height = mine ? width * CARD_RATIO : to.height;
        const type = mine ? target.dataset.zoomType ?? null : null;
        const look: GhostLook = {
            frontUrl: type === null ? null : this.art.front(type),
            backUrl: this.art.back(),
            startFace: 'back',
            // My card turns over on the way, so its face is up in my hand.
            flip: mine,
            bottom: false,
        };
        const ghost = buildGhost(look, width, height);
        const [from, until] = turnAngles(look);
        const scale = deal.deck.width / width;
        const timing: KeyframeAnimationOptions = { duration: ANIMATION_MS.dealFlight, easing: EASING.dealFlight, fill: 'forwards' };
        this.motion.layer().appendChild(ghost.el);
        try {
            await Promise.all([
                ghost.el.animate([
                    { transform: `translate(${deal.deck.left}px, ${deal.deck.top}px) scale(${scale})` },
                    { transform: `translate(${to.left}px, ${to.top}px) scale(1)` },
                ], timing).finished,
                ghost.inner.animate([{ transform: `rotateY(${from}deg)` }, { transform: `rotateY(${until}deg)` }], timing).finished,
            ]);
        } finally {
            ghost.el.remove();
        }
    }

    private writeDeck(value: number): void {
        const count = this.deckCount();
        if (count !== null) {
            count.textContent = String(value);
        }
    }

    private deckStack(): HTMLElement | null {
        return this.root.querySelector<HTMLElement>('.evo-pile-deck .evo-pile-stack');
    }

    private deckCount(): HTMLElement | null {
        return this.root.querySelector<HTMLElement>('.evo-pile-deck .evo-pile-count');
    }

    private pileCount(playerId: number): HTMLElement | null {
        return this.root.querySelector<HTMLElement>(`[data-player-id="${playerId}"] .evo-pile-hand .evo-pile-count`);
    }

    private handCards(): HTMLElement[] {
        return [...this.root.querySelectorAll<HTMLElement>('.evo-hand .evo-card')];
    }
}
