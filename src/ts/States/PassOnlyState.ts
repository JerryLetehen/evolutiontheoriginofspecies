import type { Game } from '../Game';

/**
 * Slice 0 state: the only move is one pass-like action. The status bar title comes from the PHP
 * state description. Later slices replace this with real state classes (play card, feeding, ...).
 */
export abstract class PassOnlyState {
    constructor(
        protected readonly game: Game,
        protected readonly bga: EvolutionBga,
    ) {
    }

    /** Server action name, for example actPass. */
    protected abstract action(): string;

    protected abstract label(): string;

    onEnteringState(args: unknown, isCurrentPlayerActive: boolean): void {
        if (!isCurrentPlayerActive) {
            return;
        }
        this.bga.statusBar.addActionButton(this.label(), () => this.bga.actions.performAction(this.action()));
    }
}
