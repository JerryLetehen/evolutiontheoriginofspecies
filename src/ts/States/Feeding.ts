import type { Game } from '../Game';

/** PHP state: Feeding. Tap one of your highlighted animals to give it a red token. */
export class Feeding {
    private animalIds: number[] = [];

    constructor(
        private readonly game: Game,
        private readonly bga: EvolutionBga,
    ) {
    }

    onEnteringState(args: FeedingArgs, isCurrentPlayerActive: boolean): void {
        this.animalIds = isCurrentPlayerActive ? args.animalIds.map(Number) : [];
        if (!isCurrentPlayerActive) {
            return;
        }
        this.game.setSelection({ cards: false, selectedCardId: null, animalIds: this.animalIds });
        if (this.animalIds.length === 0) {
            // Not expected in slice 1 (the server passes players without moves), but never leave a player stuck.
            this.bga.statusBar.addActionButton(_('Pass'), () => this.bga.actions.performAction('actPass'));
        }
    }

    onLeavingState(): void {
        this.animalIds = [];
        this.game.clearSelection();
    }

    onAnimalClick(animalId: number): void {
        if (!this.animalIds.includes(animalId)) {
            return;
        }
        this.bga.actions.performAction('actTakeFood', { animalId });
    }
}
