import type { Game } from '../Game';
import { AnimalMark } from '../ui/TableView';
import { traitName } from '../ui/TraitNames';

/**
 * PHP state: ShareFood. A pick about food passed on by pairwise traits:
 * - order: a button per trait, "Use Communication first" / "Use Cooperation first";
 * - animal: tap the animal that gets the red token (Communication, too few tokens in the bank).
 */
export class ShareFood {
    private active = false;
    private options: ShareFoodArgs = { kind: 'animal', fromAnimalId: 0, animalIds: [], traitIds: [] };

    constructor(
        private readonly game: Game,
        private readonly bga: EvolutionBga,
    ) {
    }

    onEnteringState(args: ShareFoodArgs, isCurrentPlayerActive: boolean): void {
        this.active = isCurrentPlayerActive;
        this.options = {
            kind: args.kind === 'order' ? 'order' : 'animal',
            fromAnimalId: Number(args.fromAnimalId),
            animalIds: (args.animalIds ?? []).map(Number),
            traitIds: args.traitIds ?? [],
        };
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
        this.bga.statusBar.removeActionButtons();
        const marks: { [animalId: number]: AnimalMark } = {};

        if (this.options.kind === 'order') {
            this.bga.statusBar.setTitle(_('${you} must choose which trait to use first'));
            this.options.traitIds.forEach((traitId) => {
                this.bga.statusBar.addActionButton(
                    _('Use ${trait} first').replace('${trait}', traitName(traitId)),
                    () => this.game.send('actShareOrder', { traitId }, () => this.show()),
                );
            });
        } else {
            this.bga.statusBar.setTitle(_('${you} must choose which animal gets the red token'));
            this.options.animalIds.forEach((id) => { marks[id] = 'feed'; });
        }

        this.game.setInput(
            { cards: false, selectedCardId: null, animals: marks, selectedAnimalId: this.options.fromAnimalId, slots: false },
            {
                onAnimalClick: (animalId) => {
                    if (this.options.kind === 'animal' && this.options.animalIds.includes(animalId)) {
                        this.game.send('actShareFood', { animalId }, () => this.show());
                    }
                },
            },
        );
    }
}
