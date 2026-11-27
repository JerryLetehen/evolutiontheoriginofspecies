import type { Game } from '../Game';
import { AnimalMark } from '../ui/TableView';

/**
 * PHP state: Feeding. Tap a highlighted animal of yours:
 * - hungry animal: it takes a red token,
 * - hungry Carnivorous: choose "Take food" or "Attack", then tap the animal to attack.
 */
export class Feeding {
    private active = false;
    private options: FeedingArgs = { animalIds: [], attacks: {}, canPass: false };
    /** The Carnivorous picked for an attack, or the animal waiting for "food or attack". */
    private picked: number | null = null;
    private mode: 'idle' | 'choose' | 'target' = 'idle';

    constructor(
        private readonly game: Game,
        private readonly bga: EvolutionBga,
    ) {
    }

    onEnteringState(args: FeedingArgs, isCurrentPlayerActive: boolean): void {
        this.active = isCurrentPlayerActive;
        this.options = {
            animalIds: (args.animalIds ?? []).map(Number),
            attacks: args.attacks ?? {},
            canPass: Boolean(args.canPass),
        };
        this.reset();
    }

    onLeavingState(): void {
        this.active = false;
        this.game.clearInput();
    }

    private attackTargets(attackerId: number): number[] {
        return (this.options.attacks[attackerId] ?? []).map(Number);
    }

    private isAttacker(animalId: number): boolean {
        return this.attackTargets(animalId).length > 0;
    }

    private reset(): void {
        this.picked = null;
        this.mode = 'idle';
        this.show();
    }

    private onAnimalClick(animalId: number): void {
        if (this.mode === 'target' && this.picked !== null) {
            if (this.attackTargets(this.picked).includes(animalId)) {
                this.game.send('actAttack', { attackerId: this.picked, targetId: animalId }, () => this.reset());
            }
            return;
        }
        const canFeed = this.options.animalIds.includes(animalId);
        const canAttack = this.isAttacker(animalId);
        if (canFeed && canAttack) {
            this.picked = animalId;
            this.mode = 'choose';
            this.show();
        } else if (canAttack) {
            this.picked = animalId;
            this.mode = 'target';
            this.show();
        } else if (canFeed) {
            this.game.send('actTakeFood', { animalId }, () => this.reset());
        }
    }

    private show(): void {
        if (!this.active) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        const marks: { [animalId: number]: AnimalMark } = {};
        const picked = this.picked;

        if (this.mode === 'target' && picked !== null) {
            this.attackTargets(picked).forEach((id) => { marks[id] = 'target'; });
            this.bga.statusBar.setTitle(_('${you} must choose an animal to attack'));
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.reset(), { color: 'secondary' });
        } else if (this.mode === 'choose' && picked !== null) {
            marks[picked] = 'attacker';
            this.bga.statusBar.addActionButton(_('Take food'), () =>
                this.game.send('actTakeFood', { animalId: picked }, () => this.reset()));
            this.bga.statusBar.addActionButton(_('Attack'), () => {
                this.mode = 'target';
                this.show();
            }, { color: 'alert' });
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.reset(), { color: 'secondary' });
        } else {
            this.options.animalIds.forEach((id) => { marks[id] = 'feed'; });
            Object.keys(this.options.attacks).map(Number).forEach((id) => {
                if (this.isAttacker(id)) {
                    marks[id] = 'attacker';
                }
            });
            if (this.options.canPass) {
                this.bga.statusBar.addActionButton(_('Pass'), () => this.game.send('actPass', {}, () => this.reset()), {
                    color: 'alert',
                    confirm: Object.keys(this.options.attacks).length > 0 ? _('Pass without attacking?') : undefined,
                });
            }
        }

        this.game.setInput(
            { cards: false, selectedCardId: null, animals: marks, selectedAnimalId: picked, slots: false },
            { onAnimalClick: (id) => this.onAnimalClick(id) },
        );
    }
}
