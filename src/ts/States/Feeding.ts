import type { Game } from '../Game';
import { AnimalMark } from '../ui/TableView';

/** One thing a player can do with a picked animal. */
interface Choice {
    label: string;
    run: () => void;
    color?: 'primary' | 'secondary' | 'alert';
    /** A free action: shown as a button even when it is the animal's only move. */
    free?: boolean;
}

/**
 * PHP state: Feeding. Tap a highlighted animal of yours. If it has one move, it happens at once.
 * If it has more (take food, store fat, attack, use fat), buttons let you choose.
 * Attack and Piracy: then tap the animal to attack or rob.
 * Grazing, Piracy and Hibernation are free: the turn goes on, and the server sends the choices again.
 */
export class Feeding {
    private active = false;
    private options: FeedingArgs = { animalIds: [], attacks: {}, fat: {}, canPass: false, grazing: [], piracy: {}, hibernation: [] };
    /** The animal the player tapped. */
    private picked: number | null = null;
    private mode: 'idle' | 'choose' | 'target' | 'pirate' = 'idle';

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
            grazing: (args.grazing ?? []).map(Number),
            piracy: args.piracy ?? {},
            hibernation: (args.hibernation ?? []).map(Number),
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

    private piracyVictims(pirateId: number): number[] {
        return (this.options.piracy[pirateId] ?? []).map(Number);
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
        if (this.options.grazing.includes(animalId)) {
            out.push({
                label: _('Use Grazing (destroy 1 red token)'),
                free: true,
                run: () => this.game.send('actGraze', { animalId }, () => this.reset()),
            });
        }
        if (this.piracyVictims(animalId).length > 0) {
            out.push({
                label: _('Use Piracy'),
                free: true,
                run: () => {
                    this.picked = animalId;
                    this.mode = 'pirate';
                    this.show();
                },
            });
        }
        if (this.options.hibernation.includes(animalId)) {
            out.push({
                label: _('Use Hibernation'),
                free: true,
                run: () => this.game.send('actHibernate', { animalId }, () => this.reset()),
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

    /**
     * Free actions straight in the status bar, so they are found without tapping an animal.
     * Grazing: one button, any grazing animal will do (all red tokens are the same).
     * Piracy and Hibernation: a button only when one animal can do it; with more, tap the animal.
     */
    private freeActionButtons(): void {
        const grazer = this.options.grazing[0];
        if (grazer !== undefined) {
            // Uses left in this feeding turn: one per unused Grazing, never more than the tokens in the bank.
            const left = Math.min(this.options.grazing.length, this.game.foodBank());
            this.bga.statusBar.addActionButton(
                _('Use Grazing (${count} left)').replace('${count}', String(left)),
                () => this.game.send('actGraze', { animalId: grazer }, () => this.reset()),
            );
        }
        const pirates = Object.keys(this.options.piracy).map(Number).filter((id) => this.piracyVictims(id).length > 0);
        if (pirates.length === 1) {
            this.bga.statusBar.addActionButton(_('Use Piracy'), () => {
                this.picked = pirates[0];
                this.mode = 'pirate';
                this.show();
            });
        }
        if (this.options.hibernation.length === 1) {
            const sleeper = this.options.hibernation[0];
            this.bga.statusBar.addActionButton(
                _('Use Hibernation'),
                () => this.game.send('actHibernate', { animalId: sleeper }, () => this.reset()),
            );
        }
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
        if (this.mode === 'pirate' && this.picked !== null) {
            if (this.piracyVictims(this.picked).includes(animalId)) {
                this.game.send('actPirate', { pirateId: this.picked, victimId: animalId }, () => this.reset());
            }
            return;
        }
        const choices = this.choices(animalId);
        // A free action (Grazing, Piracy, Hibernation) never runs on a bare tap: it always shows its button.
        if (choices.length === 1 && !choices[0].free) {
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
        } else if (this.mode === 'pirate' && picked !== null) {
            marks[picked] = 'attacker';
            this.piracyVictims(picked).forEach((id) => { marks[id] = 'target'; });
            this.bga.statusBar.setTitle(_('${you} must choose an animal to steal a token from'));
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.reset(), { color: 'secondary' });
        } else if (this.mode === 'choose' && picked !== null) {
            marks[picked] = 'attacker';
            this.choices(picked).forEach((c) => this.bga.statusBar.addActionButton(c.label, c.run, { color: c.color ?? 'primary' }));
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.reset(), { color: 'secondary' });
        } else {
            this.options.animalIds.forEach((id) => { marks[id] = 'feed'; });
            Object.keys(this.options.fat).map(Number).forEach((id) => { marks[id] = 'feed'; });
            [...this.options.grazing, ...this.options.hibernation, ...Object.keys(this.options.piracy).map(Number)]
                .forEach((id) => { marks[id] = marks[id] ?? 'feed'; });
            Object.keys(this.options.attacks).map(Number).forEach((id) => {
                if (this.attackTargets(id).length > 0) {
                    marks[id] = 'attacker';
                }
            });
            this.freeActionButtons();
            const closing = this.options.animalIds.length > 0
                || Object.keys(this.options.fat).length > 0
                || Object.values(this.options.attacks).some((t) => t.length > 0);
            this.bga.statusBar.setTitle(closing
                ? _('${you} must feed an animal or attack')
                : _('${you} may use a trait or pass'));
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
