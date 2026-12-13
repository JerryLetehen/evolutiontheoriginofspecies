import type { Game } from '../Game';
import { AnimalMark } from '../ui/TableTypes';

// The owner picks which pairwise link passes the food on next.
// A link with a clear direction: click its strip. A link that can go both ways: click the animal that
// gets the food. When that animal could get it from more than one link, click the strip first.
// @see docs/spec/open-questions.md item 48, docs/spec/11-frontend.md
export class ShareFood {
    private active = false;
    private moves: ShareMoveArgs[] = [];
    private pickedLink: number | null = null;

    constructor(
        private readonly game: Game,
        private readonly bga: EvolutionBga,
    ) {
    }

    onEnteringState(args: ShareFoodArgs, isCurrentPlayerActive: boolean): void {
        this.active = isCurrentPlayerActive;
        this.moves = (args.moves ?? []).map((m) => ({
            linkId: Number(m.linkId),
            traitId: m.traitId,
            fromAnimalId: Number(m.fromAnimalId),
            toAnimalId: Number(m.toAnimalId),
        }));
        this.pickedLink = null;
        this.show();
    }

    onLeavingState(): void {
        this.active = false;
        this.pickedLink = null;
        this.game.clearInput();
    }

    private show(): void {
        if (!this.active) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        const marks: { [animalId: number]: AnimalMark } = {};

        if (this.pickedLink !== null) {
            this.bga.statusBar.setTitle(_('${you} must choose which animal gets the food'));
            this.movesOf(this.pickedLink).forEach((m) => { marks[m.toAnimalId] = 'feed'; });
            this.bga.statusBar.addActionButton(_('Cancel'), () => {
                this.pickedLink = null;
                this.show();
            }, { color: 'secondary' });
        } else {
            this.bga.statusBar.setTitle(_('${you} must choose which pairwise trait to use'));
            this.directAnimals().forEach((id) => { marks[id] = 'feed'; });
        }
        const links = this.pickedLink === null ? [...new Set(this.moves.map((m) => m.linkId))] : [this.pickedLink];

        this.game.setInput(
            { cards: false, selectedCardId: null, animals: marks, selectedAnimalId: null, traits: links },
            {
                onTraitClick: (linkId) => this.onLink(linkId),
                onAnimalClick: (animalId) => this.onAnimal(animalId),
            },
        );
    }

    private onLink(linkId: number): void {
        const moves = this.movesOf(linkId);
        if (moves.length === 1) {
            this.send(moves[0]);
        } else if (moves.length > 1) {
            this.pickedLink = linkId;
            this.show();
        }
    }

    private onAnimal(animalId: number): void {
        if (this.pickedLink !== null) {
            const move = this.movesOf(this.pickedLink).find((m) => m.toAnimalId === animalId);
            if (move !== undefined) {
                this.send(move);
            }
            return;
        }
        if (this.directAnimals().includes(animalId)) {
            this.send(this.moves.find((m) => m.toAnimalId === animalId) as ShareMoveArgs);
        }
    }

    // Animals the owner may click at once: only one move feeds them, and that move's link goes both ways.
    private directAnimals(): number[] {
        const out: number[] = [];
        for (const m of this.moves) {
            const feedsIt = this.moves.filter((x) => x.toAnimalId === m.toAnimalId);
            if (feedsIt.length === 1 && this.movesOf(m.linkId).length > 1) {
                out.push(m.toAnimalId);
            }
        }
        return out;
    }

    private movesOf(linkId: number): ShareMoveArgs[] {
        return this.moves.filter((m) => m.linkId === linkId);
    }

    private send(move: ShareMoveArgs): void {
        this.pickedLink = null;
        this.game.send('actShareFood', { linkId: move.linkId, animalId: move.toAnimalId }, () => this.show());
    }
}
