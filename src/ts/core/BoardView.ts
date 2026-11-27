/*
 * View model of the table, and the one place that changes it.
 * No BGA, no DOM here, so this file can be tested and reused on other platforms
 * (docs/spec/05-architecture.md, Portability).
 */

export interface AnimalState {
    id: number;
    ownerId: number;
    position: number;
    red: number;
    blue: number;
    foodNeed: number;
}

export interface BoardState {
    turnNo: number;
    firstPlayerId: number;
    foodBank: number;
    /** Players who passed in the current phase. */
    passed: number[];
    lastTurn: boolean;
    animals: AnimalState[];
    deckCount: number;
    handCounts: { [playerId: number]: number };
    discardCounts: { [playerId: number]: number };
    /** The current player's hand. Empty for spectators. */
    hand: HandCard[];
}

/** Client side twins of the domain events. Same facts, no text. */
export type BoardEvent =
    | { type: 'turnStarted'; turnNo: number; firstPlayerId: number }
    | { type: 'playerPassed'; playerId: number }
    | { type: 'foodBankRolled'; size: number }
    | { type: 'animalPlayed'; playerId: number; animalId: number }
    | { type: 'foodTaken'; animalId: number; foodBank: number }
    | { type: 'animalDied'; ownerId: number; animalId: number }
    | { type: 'cardsDealt'; playerId: number; handCount: number; deckCount: number; cards: HandCard[] }
    | { type: 'lastTurnStarted' };

export function fromSnapshot(data: EvolutionTheOriginofSpeciesGamedatas): BoardState {
    return {
        turnNo: data.board.turnNo,
        firstPlayerId: data.board.firstPlayerId,
        foodBank: data.board.foodBank,
        passed: [...data.board.passed],
        lastTurn: data.board.lastTurn,
        animals: data.board.animals.map((a) => ({ ...a })),
        deckCount: data.deckCount,
        handCounts: { ...data.handCounts },
        discardCounts: { ...data.discardCounts },
        hand: data.hand.map((c) => ({ ...c })),
    };
}

export function isFed(animal: AnimalState): boolean {
    return animal.red + animal.blue >= animal.foodNeed;
}

export function animalsOf(state: BoardState, playerId: number): AnimalState[] {
    return state.animals
        .filter((a) => a.ownerId === playerId)
        .sort((a, b) => a.position - b.position);
}

export function applyEvent(state: BoardState, event: BoardEvent): BoardState {
    switch (event.type) {
        case 'turnStarted':
            // The draw phase of the previous turn removed all food tokens.
            return {
                ...state,
                turnNo: event.turnNo,
                firstPlayerId: event.firstPlayerId,
                foodBank: 0,
                passed: [],
                animals: state.animals.map((a) => ({ ...a, red: 0, blue: 0 })),
            };
        case 'playerPassed':
            return state.passed.includes(event.playerId)
                ? state
                : { ...state, passed: [...state.passed, event.playerId] };
        case 'foodBankRolled':
            // The bank is filled when the feeding phase opens, so the pass flags start again.
            return { ...state, foodBank: event.size, passed: [] };
        case 'animalPlayed': {
            const own = animalsOf(state, event.playerId);
            const position = own.length === 0 ? 1 : Math.max(...own.map((a) => a.position)) + 1;
            return {
                ...state,
                animals: [...state.animals, { id: event.animalId, ownerId: event.playerId, position, red: 0, blue: 0, foodNeed: 1 }],
                handCounts: { ...state.handCounts, [event.playerId]: Math.max(0, (state.handCounts[event.playerId] ?? 0) - 1) },
                hand: state.hand.filter((c) => c.id !== event.animalId),
            };
        }
        case 'foodTaken':
            return {
                ...state,
                foodBank: event.foodBank,
                animals: state.animals.map((a) => (a.id === event.animalId ? { ...a, red: a.red + 1 } : a)),
            };
        case 'animalDied':
            return {
                ...state,
                animals: state.animals.filter((a) => a.id !== event.animalId),
                discardCounts: { ...state.discardCounts, [event.ownerId]: (state.discardCounts[event.ownerId] ?? 0) + 1 },
            };
        case 'cardsDealt':
            return {
                ...state,
                deckCount: event.deckCount,
                handCounts: { ...state.handCounts, [event.playerId]: event.handCount },
                hand: [...state.hand, ...event.cards],
            };
        case 'lastTurnStarted':
            return { ...state, lastTurn: true };
    }
}
