import type { Game } from '../Game';

/**
 * PHP state: Development. Click a card in your hand, then choose how to play it.
 * Slice 1 has one choice: as an animal.
 */
export class Development {
    private active = false;
    private mustPlay = false;
    private selectedCardId: number | null = null;

    constructor(
        private readonly game: Game,
        private readonly bga: EvolutionBga,
    ) {
    }

    onEnteringState(args: DevelopmentArgs, isCurrentPlayerActive: boolean): void {
        this.active = isCurrentPlayerActive;
        this.mustPlay = Boolean(args.mustPlay);
        this.selectedCardId = null;
        if (!this.active) {
            return;
        }
        this.showButtons();
    }

    onLeavingState(): void {
        this.active = false;
        this.selectedCardId = null;
        this.game.clearSelection();
    }

    onCardClick(cardId: number): void {
        if (!this.active) {
            return;
        }
        this.selectedCardId = this.selectedCardId === cardId ? null : cardId;
        this.showButtons();
    }

    private showButtons(): void {
        this.game.setSelection({ cards: true, selectedCardId: this.selectedCardId, animalIds: [] });
        this.bga.statusBar.removeActionButtons();

        const cardId = this.selectedCardId;
        if (cardId !== null) {
            this.bga.statusBar.addActionButton(_('Play as animal'), () =>
                this.bga.actions.performAction('actPlayAnimal', { cardId }));
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCardClick(cardId), { color: 'secondary' });
        }
        if (this.mustPlay) {
            // No Pass button: a player with no animals must play a card first (open-questions.md, item 38).
            if (cardId === null) {
                this.bga.statusBar.setTitle(_('You have no animals: choose a card to play'));
            }
            return;
        }
        this.bga.statusBar.addActionButton(_('Pass'), () => this.bga.actions.performAction('actPass'), {
            color: 'alert',
            confirm: this.game.hand().length > 0 ? _('Pass and play no more cards this turn?') : undefined,
        });
    }
}
