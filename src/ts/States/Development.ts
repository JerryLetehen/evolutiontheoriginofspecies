import type { Game } from '../Game';
import { AnimalMark } from '../ui/TableView';
import { traitName } from '../ui/TraitNames';

/**
 * PHP state: Development. Tap a card in your hand, then choose how to play it:
 * - as an animal: tap the place in your row (before, between or after your animals),
 * - as a trait: tap the animal it goes on,
 * - as a pairwise trait: tap the first animal, then the second (for Symbiosis the first is the symbiont).
 */
export class Development {
    private active = false;
    private mustPlay = false;
    private targets: { [cardId: number]: { [face: string]: number[] } } = {};
    private pairTargets: { [cardId: number]: { [face: string]: { [animalId: number]: number[] } } } = {};
    /** Pairwise trait: the first animal already picked. */
    private pairFirst: number | null = null;
    private selectedCardId: number | null = null;
    private placingFace: FaceId | null = null;
    /** Choosing where the new animal goes in my row. */
    private placingAnimal = false;

    constructor(
        private readonly game: Game,
        private readonly bga: EvolutionBga,
    ) {
    }

    onEnteringState(args: DevelopmentArgs, isCurrentPlayerActive: boolean): void {
        this.active = isCurrentPlayerActive;
        this.mustPlay = Boolean(args.mustPlay);
        this.targets = args._private?.traitTargets ?? {};
        this.pairTargets = args._private?.pairTargets ?? {};
        this.pairFirst = null;
        this.selectedCardId = null;
        this.placingFace = null;
        this.placingAnimal = false;
        this.show();
    }

    onLeavingState(): void {
        this.active = false;
        this.game.clearInput();
    }

    private onCardClick(cardId: number): void {
        this.selectedCardId = this.selectedCardId === cardId ? null : cardId;
        this.placingFace = null;
        this.pairFirst = null;
        this.placingAnimal = false;
        this.show();
    }

    private onSlotClick(position: number): void {
        const cardId = this.selectedCardId;
        if (cardId === null || !this.placingAnimal) {
            return;
        }
        this.game.send('actPlayAnimal', { cardId, position }, () => this.show());
    }

    /** With no animals there is only one place, so the card is played at once. */
    private playAsAnimal(cardId: number): void {
        if (this.game.myAnimalCount() === 0) {
            this.game.send('actPlayAnimal', { cardId, position: 1 }, () => this.show());
            return;
        }
        this.placingAnimal = true;
        this.show();
    }

    private onAnimalClick(animalId: number): void {
        const cardId = this.selectedCardId;
        const face = this.placingFace;
        if (cardId === null || face === null) {
            return;
        }
        if (this.isPair(cardId, face)) {
            if (this.pairFirst === null) {
                if (this.pairStarts(cardId, face).includes(animalId)) {
                    this.pairFirst = animalId;
                    this.show();
                }
            } else if (this.pairEnds(cardId, face, this.pairFirst).includes(animalId)) {
                const first = this.pairFirst;
                this.game.send('actPlayPairTrait', { cardId, animalId: first, partnerId: animalId, face }, () => {
                    this.pairFirst = null;
                    this.show();
                });
            }
            return;
        }
        if (this.faceTargets(cardId, face).includes(animalId)) {
            this.game.send('actPlayTrait', { cardId, animalId, face }, () => this.show());
        }
    }

    private faceTargets(cardId: number, face: FaceId): number[] {
        return (this.targets[cardId]?.[face] ?? []).map(Number);
    }

    private isPair(cardId: number, face: FaceId): boolean {
        return this.pairTargets[cardId]?.[face] !== undefined;
    }

    private pairStarts(cardId: number, face: FaceId): number[] {
        return Object.keys(this.pairTargets[cardId]?.[face] ?? {}).map(Number);
    }

    private pairEnds(cardId: number, face: FaceId, first: number): number[] {
        return (this.pairTargets[cardId]?.[face]?.[first] ?? []).map(Number);
    }

    private isDirected(cardId: number, face: FaceId): boolean {
        const info = this.game.cardInfo(cardId);
        return Boolean(face === 'top' ? info?.topDirected : info?.bottomDirected);
    }

    private show(): void {
        if (!this.active) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        const marks: { [animalId: number]: AnimalMark } = {};
        const cardId = this.selectedCardId;

        if (cardId !== null && this.placingAnimal) {
            this.bga.statusBar.setTitle(_('${you} must choose a place for the animal'));
            this.bga.statusBar.addActionButton(_('Cancel'), () => {
                this.placingAnimal = false;
                this.show();
            }, { color: 'secondary' });
        } else if (cardId !== null && this.placingFace !== null && this.isPair(cardId, this.placingFace)) {
            const face = this.placingFace;
            const first = this.pairFirst;
            const directed = this.isDirected(cardId, face);
            if (first === null) {
                this.pairStarts(cardId, face).forEach((id) => { marks[id] = 'place'; });
                this.bga.statusBar.setTitle(directed
                    ? _('${you} must choose the symbiont (the animal that protects)')
                    : _('${you} must choose the first animal'));
            } else {
                this.pairEnds(cardId, face, first).forEach((id) => { marks[id] = 'place'; });
                this.bga.statusBar.setTitle(directed
                    ? _('${you} must choose the animal it protects')
                    : _('${you} must choose the second animal'));
            }
            this.bga.statusBar.addActionButton(_('Cancel'), () => {
                this.placingFace = null;
                this.pairFirst = null;
                this.show();
            }, { color: 'secondary' });
        } else if (cardId !== null && this.placingFace !== null) {
            const face = this.placingFace;
            this.faceTargets(cardId, face).forEach((id) => { marks[id] = 'place'; });
            this.bga.statusBar.setTitle(_('${you} must choose an animal'));
            this.bga.statusBar.addActionButton(_('Cancel'), () => {
                this.placingFace = null;
                this.show();
            }, { color: 'secondary' });
        } else if (cardId !== null) {
            this.bga.statusBar.addActionButton(_('Play as animal'), () => this.playAsAnimal(cardId));
            const info = this.game.cardInfo(cardId);
            (['top', 'bottom'] as FaceId[]).forEach((face) => {
                const traitId = info?.[face] ?? null;
                if (traitId !== null && (this.faceTargets(cardId, face).length > 0 || this.pairStarts(cardId, face).length > 0)) {
                    this.bga.statusBar.addActionButton(
                        _('Play ${trait}').replace('${trait}', traitName(traitId)),
                        () => {
                            this.placingFace = face;
                            this.show();
                        },
                    );
                }
            });
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCardClick(cardId), { color: 'secondary' });
        } else if (this.mustPlay) {
            // No Pass button: a player with no animals must play a card first (open-questions.md, item 38).
            this.bga.statusBar.setTitle(_('You have no animals: choose a card to play'));
        } else {
            this.bga.statusBar.addActionButton(_('Pass'), () => this.game.send('actPass', {}, () => this.show()), {
                color: 'alert',
                confirm: this.game.hand().length > 0 ? _('Pass and play no more cards this turn?') : undefined,
            });
        }

        const choosing = this.placingFace !== null || this.placingAnimal;
        this.game.setInput(
            { cards: !choosing, selectedCardId: cardId, animals: marks, selectedAnimalId: this.pairFirst, slots: this.placingAnimal },
            {
                onCardClick: (id) => this.onCardClick(id),
                onAnimalClick: (id) => this.onAnimalClick(id),
                onSlotClick: (position) => this.onSlotClick(position),
            },
        );
    }
}
