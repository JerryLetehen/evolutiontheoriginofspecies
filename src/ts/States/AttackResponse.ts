import type { Game } from '../Game';
import { AnimalMark } from '../ui/TableView';
import { traitName } from '../ui/TraitNames';

/**
 * PHP state: AttackResponse. The owner of the attacked animal answers.
 * The input comes from the defense kind, not from the trait: 'none' is a button, 'animal' is a tap on
 * a highlighted animal, 'trait' is a tap on a highlighted trait of the attacked animal.
 * One defense with a pick: the picks show at once. Several defenses: a button each, then the pick.
 */
export class AttackResponse {
    private active = false;
    private options: AttackResponseArgs = { attackerId: 0, targetId: 0, canDecline: false, defenses: [] };
    /** The defense whose pick is shown, or null for the button list. */
    private picking: DefenseArgs | null = null;

    constructor(
        private readonly game: Game,
        private readonly bga: EvolutionBga,
    ) {
    }

    onEnteringState(args: AttackResponseArgs, isCurrentPlayerActive: boolean): void {
        this.active = isCurrentPlayerActive;
        this.options = {
            attackerId: Number(args.attackerId),
            targetId: Number(args.targetId),
            canDecline: Boolean(args.canDecline),
            defenses: (args.defenses ?? []).map((d) => ({ ...d, cardId: Number(d.cardId), choices: d.choices.map(Number) })),
        };
        this.reset();
    }

    onLeavingState(): void {
        this.active = false;
        this.game.clearInput();
    }

    private reset(): void {
        const { defenses } = this.options;
        this.picking = defenses.length === 1 && defenses[0].kind !== 'none' ? defenses[0] : null;
        this.show();
    }

    private defend(defense: DefenseArgs, choice: number): void {
        this.game.send('actDefend', { traitId: defense.traitId, choice }, () => this.reset());
    }

    private show(): void {
        if (!this.active) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        const marks: { [animalId: number]: AnimalMark } = { [this.options.attackerId]: 'attacker' };
        let traits: number[] = [];
        const picking = this.picking;

        if (picking !== null) {
            const name = traitName(picking.traitId);
            if (picking.kind === 'animal') {
                picking.choices.forEach((id) => { marks[id] = 'place'; });
                this.bga.statusBar.setTitle(_('${you} must choose the animal the attack goes to (${trait})').replace('${trait}', name));
            } else {
                traits = picking.choices;
                this.bga.statusBar.setTitle(_('${you} must choose a trait to drop (${trait})').replace('${trait}', name));
            }
            if (this.options.defenses.length > 1) {
                this.bga.statusBar.addActionButton(_('Cancel'), () => { this.picking = null; this.show(); }, { color: 'secondary' });
            }
        } else {
            this.bga.statusBar.setTitle(_('${you} must answer the attack'));
            this.options.defenses.forEach((d) => {
                const label = _('Use ${trait}').replace('${trait}', traitName(d.traitId));
                this.bga.statusBar.addActionButton(label, () => {
                    if (d.kind === 'none') {
                        this.defend(d, d.choices[0]);
                    } else {
                        this.picking = d;
                        this.show();
                    }
                });
            });
        }

        if (this.options.canDecline) {
            this.bga.statusBar.addActionButton(_('Use no defense'), () => this.game.send('actDecline', {}, () => this.reset()), {
                color: 'alert',
                confirm: _('Your animal will be eaten. Use no defense?'),
            });
        }

        this.game.setInput(
            { cards: false, selectedCardId: null, animals: marks, selectedAnimalId: this.options.targetId, slots: false, traits },
            {
                onAnimalClick: (id) => {
                    if (picking?.kind === 'animal' && picking.choices.includes(id)) {
                        this.defend(picking, id);
                    }
                },
                onTraitClick: (cardId) => {
                    if (picking?.kind === 'trait' && picking.choices.includes(cardId)) {
                        this.defend(picking, cardId);
                    }
                },
            },
        );
    }
}
