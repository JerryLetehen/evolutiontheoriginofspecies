import { CardArt } from './CardArt';
import { driftCheckEnabled, findDrift } from './DriftCheck';
import { LayoutSlide } from './LayoutSlide';
import { Motion } from './Motion';
import { safeType } from './TableFormat';
import { TableScene } from './TableScene';
import { TableHandlers, TableInput } from './TableTypes';

// Click handling and the zoom layer around the table scene.
// @see docs/spec/11-frontend.md
export class TableView {
    private readonly zoom: HTMLElement;
    private readonly scene: TableScene;
    private readonly slide: LayoutSlide;

    constructor(
        private readonly root: HTMLElement,
        private readonly art: CardArt,
        motion: Motion,
        handlers: TableHandlers,
    ) {
        this.scene = new TableScene(root, art, motion);
        this.slide = new LayoutSlide(root, motion);
        this.zoom = document.createElement('div');
        this.zoom.className = 'evo-zoom';
        this.zoom.hidden = true;
        document.body.appendChild(this.zoom);
        this.zoom.addEventListener('click', () => { this.zoom.hidden = true; });
        window.addEventListener('resize', () => this.scene.layoutLinks());

        this.root.addEventListener('click', (event) => {
            const target = event.target as HTMLElement;
            if (target.closest('.evo-poisoned')) {
                this.showNote(_('This animal ate a poisonous animal. It will die in the extinction phase.'));
                return;
            }
            const roleNote = target.closest<HTMLElement>('[data-note]');
            if (roleNote) {
                this.showNote(roleNote.dataset.note ?? '');
                return;
            }
            const info = target.closest<HTMLElement>('.evo-card-info');
            if (info) {
                const owner = info.closest<HTMLElement>('[data-zoom-type]');
                this.showZoom(owner?.dataset.zoomType ?? 'blank', false);
                return;
            }
            const trait = target.closest<HTMLElement>('[data-trait-card-id]');
            if (trait && trait.classList.contains('evo-selectable')) {
                handlers.onTraitClick(Number(trait.dataset.traitCardId));
                return;
            }
            const card = target.closest<HTMLElement>('[data-card-id]');
            if (card && card.classList.contains('evo-selectable')) {
                handlers.onCardClick(Number(card.dataset.cardId));
                return;
            }
            const animal = target.closest<HTMLElement>('[data-animal-id]');
            if (animal && animal.classList.contains('evo-selectable')) {
                handlers.onAnimalClick(Number(animal.dataset.animalId));
                return;
            }
            const zoomable = target.closest<HTMLElement>('[data-zoom-type]');
            if (zoomable) {
                this.showZoom(zoomable.dataset.zoomType ?? 'blank', zoomable.dataset.zoomFace === 'bottom');
            }
        });
    }

    // Waits until the attack arrow has been fully visible for a while (the next step of the attack comes after).
    holdAttackArrow(): Promise<void> {
        return this.scene.arrow.hold();
    }

    // Waits until the attack arrow has finished moving or fading.
    attackArrowSettled(): Promise<unknown> {
        return this.scene.arrow.settled();
    }

    // `layout` is false when only the selection changed (a click, a new input state). The board is the same, so
    // nothing moves: the classes are updated, and the slide, the link layout and the arrow are skipped.
    sync(input: TableInput, layout = true): void {
        const slide = layout ? this.slide.capture() : null;
        this.scene.sync(input, layout);
        slide?.play();
        if (driftCheckEnabled()) {
            const drift = findDrift(this.root, input, this.art);
            if (drift !== null) {
                console.warn(`[evolution] screen differs from a fresh build: ${drift}`);
            }
        }
    }

    private showNote(text: string): void {
        const note = document.createElement('div');
        note.className = 'evo-note';
        const p = document.createElement('p');
        p.textContent = text;
        const close = document.createElement('button');
        close.textContent = _('Close');
        close.addEventListener('click', () => { this.zoom.hidden = true; });
        note.append(p, close);
        note.addEventListener('click', (event) => event.stopPropagation());
        this.zoom.replaceChildren(note);
        this.zoom.hidden = false;
    }

    // Every zoomed card has a button that turns it, to read the other side. The turn is only in this view.
    private showZoom(type: string, bottom: boolean): void {
        const url = this.art.front(safeType(type));
        if (url === null) {
            return;
        }
        const card = document.createElement('div');
        card.className = `evo-zoom-card${bottom ? ' evo-face-bottom' : ''}`;
        card.style.backgroundImage = `url("${url}")`;
        // The frame does not turn, so the shadow stays put when the card turns.
        const frame = document.createElement('div');
        frame.className = 'evo-zoom-frame';
        frame.append(card);
        const turn = document.createElement('button');
        turn.className = 'evo-zoom-turn';
        turn.textContent = '\u27F3';
        turn.title = _('Turn the card');
        turn.setAttribute('aria-label', _('Turn the card'));
        turn.addEventListener('click', (event) => {
            event.stopPropagation();
            card.classList.toggle('evo-face-bottom');
        });
        frame.append(turn);
        this.zoom.replaceChildren(frame);
        this.zoom.hidden = false;
    }
}
