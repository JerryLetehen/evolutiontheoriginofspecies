import type { Game } from '../Game';
import { AnimalMark } from '../ui/TableView';

/** One thing a player can do with a picked animal. */
interface Choice {
    label: string;
    run: () => void;
    color?: 'primary' | 'secondary' | 'alert';
}

/**
 * PHP state: Feeding. Tap a highlighted animal of yours. If it has one move, it happens at once.
 * If it has more (take food, store fat, attack, use fat), buttons let you choose.
 * Attack: then tap the animal to attack.
 */
export class Feeding {
    private active = false;
    private options: FeedingArgs = { animalIds: [], attacks: {}, fat: {}, canPass: false };
    /** The animal the player tapped. */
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
            fat: args.fat ?? {},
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

    private maxFat(animalId: number): number {
        return Number(this.options.fat[animalId] ?? 0);
    }

    /** Everything this animal can do now. */
    private choices(animalId: number): Choice[] {
        const out: Choice[] = [];
        if (this.options.animalIds.includes(animalId)) {
            out.push({
                label: this.game.isAnimalFed(animalId) ? _('Store as fat') : _('Take food'),
                run: () => this.game.send('actTakeFood', { animalId }, () => this.reset()),
            });
        }
        if (this.attackTargets(animalId).length > 0) {
            out.push({
                label: _('Attack'),
                color: 'alert',
                run: () => {
                    this.picked = animalId;
                    this.mode = 'target';
                    this.show();
                },
            });
        }
        for (let count = 1; count <= this.maxFat(animalId); count++) {
            out.push({
                label: _('Use ${count} fat').replace('${count}', String(count)),
                run: () => this.game.send('actUseFat', { animalId, count }, () => this.reset()),
            });
        }
        return out;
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
        const choices = this.choices(animalId);
        if (choices.length === 1) {
            choices[0].run();
        } else if (choices.length > 1) {
            this.picked = animalId;
            this.mode = 'choose';
            this.show();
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
            this.choices(picked).forEach((c) => this.bga.statusBar.addActionButton(c.label, c.run, { color: c.color ?? 'primary' }));
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.reset(), { color: 'secondary' });
        } else {
            this.options.animalIds.forEach((id) => { marks[id] = 'feed'; });
            Object.keys(this.options.fat).map(Number).forEach((id) => { marks[id] = 'feed'; });
            Object.keys(this.options.attacks).map(Number).forEach((id) => {
                if (this.attackTargets(id).length > 0) {
                    marks[id] = 'attacker';
                }
            });
            if (this.options.canPass) {
                const hasMoves = Object.keys(marks).length > 0;
                this.bga.statusBar.addActionButton(_('Pass'), () => this.game.send('actPass', {}, () => this.reset()), {
                    color: 'alert',
                    confirm: hasMoves ? _('Pass and make no more moves this phase?') : undefined,
                });
            }
        }

        this.game.setInput(
            { cards: false, selectedCardId: null, animals: marks, selectedAnimalId: picked, slots: false },
            { onAnimalClick: (id) => this.onAnimalClick(id) },
        );
    }
}
