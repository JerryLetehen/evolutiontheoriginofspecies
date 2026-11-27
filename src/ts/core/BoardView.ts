/*
 * View model of the table, and the one place that changes it.
 * No BGA, no DOM here, so this file can be tested and reused on other platforms
 * (docs/spec/05-architecture.md, Portability).
 */

export interface BoardState {
    turnNo: number;
    firstPlayerId: number;
    foodBank: number;
    /** Players who passed in the current phase. */
    passed: number[];
}

/** Client side twins of the domain events. Same facts, no text. */
export type BoardEvent =
    | { type: 'turnStarted'; turnNo: number; firstPlayerId: number }
    | { type: 'playerPassed'; playerId: number }
    | { type: 'foodBankRolled'; size: number };

export function fromSnapshot(snapshot: BoardSnapshot): BoardState {
    return {
        turnNo: snapshot.turnNo,
        firstPlayerId: snapshot.firstPlayerId,
        foodBank: snapshot.foodBank,
        passed: [...snapshot.passed],
    };
}

export function applyEvent(state: BoardState, event: BoardEvent): BoardState {
    switch (event.type) {
        case 'turnStarted':
            // A new turn opens the development phase. Leftover food is gone.
            return { ...state, turnNo: event.turnNo, firstPlayerId: event.firstPlayerId, foodBank: 0, passed: [] };
        case 'playerPassed':
            return state.passed.includes(event.playerId)
                ? state
                : { ...state, passed: [...state.passed, event.playerId] };
        case 'foodBankRolled':
            // The bank is filled when the feeding phase opens, so the pass flags start again.
            return { ...state, foodBank: event.size, passed: [] };
    }
}
