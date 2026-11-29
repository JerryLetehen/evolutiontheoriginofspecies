import type { Game } from '../Game';
import { AnimalMark } from '../ui/TableView';

/**
 * PHP state: ShareFood. Communication wants more red tokens than the food bank has, so the player taps
 * the animal that gets the next one. The title comes from the PHP state description.
 */
export class ShareFood {
    private active = false;
    private options: ShareFoodArgs = { fromAnimalId: 0, animalIds: [] };

    constructor(
        private readonly game: Game,
        private readonly bga: EvolutionBga,
    ) {
    }

    onEnteringState(args: ShareFoodArgs, isCurrentPlayerActive: boolean): void {
        this.active = isCurrentPlayerActive;
        this.options = { fromAnimalId: Number(args.fromAnimalId), animalIds: (args.animalIds ?? []).map(Number) };
        this.show();
    }

    onLeavingState(): void {
        this.active = false;
        this.game.clearInput();
    }

    private show(): void {
        if (!this.active) {
            return;
        }
        const marks: { [animalId: number]: AnimalMark } = {};
        this.options.animalIds.forEach((id) => { marks[id] = 'feed'; });
        this.game.setInput(
            { cards: false, selectedCardId: null, animals: marks, selectedAnimalId: this.options.fromAnimalId, slots: false },
            {
                onAnimalClick: (animalId) => {
                    if (this.options.animalIds.includes(animalId)) {
                        this.game.send('actShareFood', { animalId }, () => this.show());
                    }
                },
            },
        );
    }
}
