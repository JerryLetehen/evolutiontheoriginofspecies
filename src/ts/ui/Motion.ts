import { applyTableLayout } from './TableLayout';

// Shared base for animations: one overlay layer above the page, and the switch that turns
// animations off. Animations only show what the server already decided, never a rule.
// @see docs/spec/11-frontend.md ("Animations")
export class Motion {
    private layerEl: HTMLElement | null = null;

    // `active` is BGA's "animations on" setting (gameui.bgaAnimationsActive).
    constructor(private readonly active: () => boolean) {
    }

    // Off when the player turned animations off (also during replays), when the system asks for
    // reduced motion, or when the browser cannot animate.
    enabled(): boolean {
        if (!this.active() || typeof Element.prototype.animate !== 'function') {
            return false;
        }
        return !(typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    // A fixed layer over the page, so a flying card is never cut off by the scrolling field.
    layer(): HTMLElement {
        if (this.layerEl === null) {
            this.layerEl = document.createElement('div');
            this.layerEl.className = 'evo-motion-layer';
            // Copies of table cards live in this layer, so it has the same sizes as the table.
            applyTableLayout(this.layerEl);
            document.body.appendChild(this.layerEl);
        }
        return this.layerEl;
    }

    wait(ms: number): Promise<void> {
        return new Promise((resolve) => window.setTimeout(resolve, ms));
    }
}
