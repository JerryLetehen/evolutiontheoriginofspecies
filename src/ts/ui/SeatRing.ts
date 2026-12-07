// Where the other players sit around the table on a wide screen.
// Seats are spaced evenly on an oval. The turn order after me runs up the left side,
// over the top and down the right side (clockwise on screen). Screen-only code, never rules.
// @see docs/spec/11-frontend.md ("Seat layout")

export interface SeatSlot {
    col: number;
    row: number;
}

// `players` counts everybody, me included. Returns one slot per other player, in turn order after me.
// Ring of 2: one column. Ring of 3: two columns. 4 or more: three columns and rows 1 (top) to 4 (low).
export function ringSlots(players: number): SeatSlot[] {
    if (players <= 2) {
        return players === 2 ? [{ col: 1, row: 1 }] : [];
    }
    if (players === 3) {
        return [{ col: 1, row: 1 }, { col: 2, row: 1 }];
    }
    const slots: SeatSlot[] = [];
    for (let i = 1; i < players; i++) {
        const angle = (2 * Math.PI * i) / players;
        const x = -Math.sin(angle); // mirrored: the next player is on the left
        const y = Math.cos(angle);
        const col = x < -0.3 ? 1 : x > 0.3 ? 3 : 2;
        const row = y <= -0.9 ? 1 : y <= -0.45 ? 2 : y < 0.45 ? 3 : 4;
        slots.push({ col, row });
    }
    return slots;
}

export function ringClass(players: number): string {
    return players <= 2 ? 'evo-ring-2' : players === 3 ? 'evo-ring-3' : 'evo-ring-n';
}
