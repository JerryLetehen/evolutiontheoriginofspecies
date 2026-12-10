import { ANIMATION_MS } from './AnimationTimings';
import { EASING } from './Easings';
import { CardArt } from './CardArt';
import { Flight } from './CardFlights';
import { Motion } from './Motion';

const HIDDEN = 'evo-flight-hidden';
const NO_FLIGHT: Flight = { run: () => Promise.resolve() };

type TokenKind = 'red' | 'blue' | 'fat';

// Where a token comes from: the red tokens in the middle, the blue token supply, or another animal (Piracy).
export type TokenSource =
    | { kind: 'bank' }
    | { kind: 'supply' }
    | { kind: 'animal'; animalId: number; token: 'red' | 'blue' };

function kindOf(token: Element): TokenKind {
    return token.classList.contains('evo-token-fat') ? 'fat' : token.classList.contains('evo-token-blue') ? 'blue' : 'red';
}

const ORDER: TokenKind[] = ['red', 'blue', 'fat'];

// Food tokens that move. A token that is new on an animal (red, blue, or fat on a Fat Tissue) flies
// from its source. Several new tokens fly one at a time, in order.
// Use: `prepare` before the scene changes, then change the scene, then `await run()`.
// @see docs/spec/11-frontend.md ("Animations")
export class TokenFlights {
    constructor(
        private readonly root: HTMLElement,
        private readonly art: CardArt,
        private readonly motion: Motion,
    ) {
    }

    // The red tokens of a new food bank appear one after the other in the middle.
    prepareFill(): Flight {
        if (!this.motion.enabled()) {
            return NO_FLIGHT;
        }
        const before = new Set(this.bankTokens());
        return {
            run: async () => {
                const added = this.bankTokens().filter((t) => !before.has(t));
                const step = Math.min(ANIMATION_MS.bankPopStep, ANIMATION_MS.bankPopTotal / Math.max(1, added.length));
                await Promise.all(added.map((token, i) => token.animate(
                    [{ transform: 'scale(0)', opacity: 0 }, { transform: 'scale(1)', opacity: 1 }],
                    { duration: ANIMATION_MS.bankPop, delay: i * step, easing: EASING.bankPop, fill: 'both' },
                ).finished));
            },
        };
    }

    // `animalId` is the animal that gets the tokens.
    prepare(animalId: number, source: TokenSource): Flight {
        if (!this.motion.enabled()) {
            return NO_FLIGHT;
        }
        const stack = this.stackOf(animalId);
        const from = this.sourceRect(source);
        if (stack === null || from === null) {
            return NO_FLIGHT;
        }
        const before = new Set(this.tokensIn(stack));
        return { run: () => this.fly(animalId, before, from) };
    }

    // Grazing: a red token flies from the middle to the Grazing trait card and fades out.
    // Call before the scene changes: the token leaves the bank then.
    prepareDestroy(traitCardId: number): Flight {
        if (!this.motion.enabled()) {
            return NO_FLIGHT;
        }
        const from = this.sourceRect({ kind: 'bank' });
        const trait = this.root.querySelector<HTMLElement>(`.evo-trait[data-trait-card-id="${traitCardId}"]`);
        if (from === null || trait === null) {
            return NO_FLIGHT;
        }
        const to = trait.getBoundingClientRect();
        return { run: () => this.flyAway(from, to) };
    }

    private async flyAway(from: DOMRect, to: DOMRect): Promise<void> {
        const ghost = document.createElement('div');
        ghost.className = 'evo-token-ghost';
        ghost.style.width = `${from.width}px`;
        ghost.style.height = `${from.height}px`;
        ghost.style.backgroundImage = `url("${this.art.token('red')}")`;
        this.motion.layer().appendChild(ghost);
        const x = to.left + (to.width - from.width) / 2;
        const y = to.top + (to.height - from.height) / 2;
        try {
            await ghost.animate([
                { transform: `translate(${from.left}px, ${from.top}px) scale(1)`, opacity: 1 },
                { transform: `translate(${x}px, ${y}px) scale(1)`, opacity: 1, offset: 0.7 },
                { transform: `translate(${x}px, ${y}px) scale(0.6)`, opacity: 0 },
            ], { duration: ANIMATION_MS.grazingFlight, easing: EASING.grazingFlight, fill: 'forwards' }).finished;
        } finally {
            ghost.remove();
        }
    }

    private stackOf(animalId: number): HTMLElement | null {
        return this.root.querySelector<HTMLElement>(`.evo-animal[data-animal-id="${animalId}"]`)?.closest<HTMLElement>('.evo-animal-stack') ?? null;
    }

    private tokensIn(stack: HTMLElement): HTMLElement[] {
        return [...stack.querySelectorAll<HTMLElement>('.evo-token')];
    }

    private bankTokens(): HTMLElement[] {
        return [...this.root.querySelectorAll<HTMLElement>('.evo-bank-tokens .evo-token')];
    }

    private sourceRect(source: TokenSource): DOMRect | null {
        let el: Element | null | undefined = null;
        if (source.kind === 'bank') {
            el = this.bankTokens().pop();
        } else if (source.kind === 'supply') {
            el = this.root.querySelector('.evo-supply .evo-token');
        } else {
            const stack = this.stackOf(source.animalId);
            el = stack === null ? null : this.tokensIn(stack).filter((t) => kindOf(t) === source.token).pop();
        }
        return el ? el.getBoundingClientRect() : null;
    }

    private async fly(animalId: number, before: Set<HTMLElement>, from: DOMRect): Promise<void> {
        const stack = this.stackOf(animalId);
        if (stack === null) {
            return;
        }
        const added = this.tokensIn(stack)
            .filter((t) => !before.has(t))
            .sort((a, b) => ORDER.indexOf(kindOf(a)) - ORDER.indexOf(kindOf(b)));
        added.forEach((t) => t.classList.add(HIDDEN));
        try {
            for (const token of added) {
                await this.flyOne(token, from);
                token.classList.remove(HIDDEN);
            }
        } finally {
            added.forEach((t) => t.classList.remove(HIDDEN));
        }
    }

    private async flyOne(token: HTMLElement, from: DOMRect): Promise<void> {
        const to = token.getBoundingClientRect();
        const ghost = document.createElement('div');
        ghost.className = 'evo-token-ghost';
        ghost.style.width = `${to.width}px`;
        ghost.style.height = `${to.height}px`;
        ghost.style.backgroundImage = `url("${this.art.token(kindOf(token))}")`;
        this.motion.layer().appendChild(ghost);
        const scale = from.width / to.width;
        const midX = (from.left + to.left) / 2;
        const midY = (from.top + to.top) / 2 - 30;
        try {
            await ghost.animate([
                { transform: `translate(${from.left}px, ${from.top}px) scale(${scale})` },
                { transform: `translate(${midX}px, ${midY}px) scale(1.25)`, offset: 0.5 },
                { transform: `translate(${to.left}px, ${to.top}px) scale(1)` },
            ], { duration: ANIMATION_MS.tokenFlight, easing: EASING.tokenFlight, fill: 'forwards' }).finished;
        } finally {
            ghost.remove();
        }
    }
}
