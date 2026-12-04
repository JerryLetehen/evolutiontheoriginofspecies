import { BoardState } from '../core/BoardView';

export type AnimalMark = 'feed' | 'place' | 'attacker' | 'target';

export interface Selection {
    cards: boolean;
    selectedCardId: number | null;
    animals: { [animalId: number]: AnimalMark };
    selectedAnimalId: number | null;
    traits?: number[];
}

export const NO_SELECTION: Selection = {
    cards: false, selectedCardId: null, animals: {}, selectedAnimalId: null,
};

export interface PlayerInfo {
    id: number;
    name: string;
    color: string;
}

export interface TableInput {
    board: BoardState;
    seats: PlayerInfo[];
    meId: number | null;
    selection: Selection;
}

export interface TableHandlers {
    onCardClick(cardId: number): void;
    onAnimalClick(animalId: number): void;
    onTraitClick(cardId: number): void;
}
