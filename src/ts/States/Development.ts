import type { Game } from '../Game';
import { AnimalMark } from '../ui/TableView';
import { traitName } from '../ui/TraitNames';

/**
 * PHP state: Development. Tap a card in your hand, then choose how to play it:
 * as an animal, or one of its traits. For a trait, tap the animal it goes on.
 */
export class Development {
    private active = false;
    private mustPlay = false;
    private targets: { [cardId: number]: { [face: string]: number[] } } = {};
    private selectedCardId: number | null = null;
    private placingFace: FaceId | null = null;

    constructor(
        private readonly game: Game,
        private readonly bga: EvolutionBga,
    ) {
    }

    onEnteringState(args: DevelopmentArgs, isCurrentPlayerActive: boolean): void {
        this.active = isCurrentPlayerActive;
        this.mustPlay = Boolean(args.mustPlay);
        this.targets = args._private?.traitTargets ?? {};
        this.selectedCardId = null;
        this.placingFace = null;
        this.show();
    }

    onLeavingState(): void {
        this.active = false;
        this.game.clearInput();
    }

    private onCardClick(cardId: number): void {
        this.selectedCardId = this.selectedCardId === cardId ? null : cardId;
        this.placingFace = null;
        this.show();
    }

    private onAnimalClick(animalId: number): void {
        const cardId = this.selectedCardId;
        const face = this.placingFace;
        if (cardId === null || face === null || !this.faceTargets(cardId, face).includes(animalId)) {
            return;
        }
        this.bga.actions.performAction('actPlayTrait', { cardId, animalId, face });
    }

    private faceTargets(cardId: number, face: FaceId): number[] {
        return (this.targets[cardId]?.[face] ?? []).map(Number);
    }

    private show(): void {
        if (!this.active) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        const marks: { [animalId: number]: AnimalMark } = {};
        const cardId = this.selectedCardId;

        if (cardId !== null && this.placingFace !== null) {
            const face = this.placingFace;
            this.faceTargets(cardId, face).forEach((id) => { marks[id] = 'place'; });
            this.bga.statusBar.setTitle(_('${you} must choose an animal'));
            this.bga.statusBar.addActionButton(_('Cancel'), () => {
                this.placingFace = null;
                this.show();
            }, { color: 'secondary' });
        } else if (cardId !== null) {
            this.bga.statusBar.addActionButton(_('Play as animal'), () =>
                this.bga.actions.performAction('actPlayAnimal', { cardId }));
            const info = this.game.cardInfo(cardId);
            (['top', 'bottom'] as FaceId[]).forEach((face) => {
                const traitId = info?.[face] ?? null;
                if (traitId !== null && this.faceTargets(cardId, face).length > 0) {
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
            this.bga.statusBar.addActionButton(_('Pass'), () => this.bga.actions.performAction('actPass'), {
                color: 'alert',
                confirm: this.game.hand().length > 0 ? _('Pass and play no more cards this turn?') : undefined,
            });
        }

        this.game.setInput(
            { cards: this.placingFace === null, selectedCardId: cardId, animals: marks, selectedAnimalId: null },
            { onCardClick: (id) => this.onCardClick(id), onAnimalClick: (id) => this.onAnimalClick(id) },
        );
    }
}
