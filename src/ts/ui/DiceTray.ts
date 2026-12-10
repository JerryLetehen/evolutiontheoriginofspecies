import { ANIMATION_MS } from './AnimationTimings';
import { EASING } from './Easings';
import { Motion } from './Motion';

// Pips of a die face on a 3 x 3 grid (cells 0 to 8, row by row).
const PIPS: { [value: number]: number[] } = {
    1: [4],
    2: [0, 8],
    3: [0, 4, 8],
    4: [0, 2, 6, 8],
    5: [0, 2, 4, 6, 8],
    6: [0, 2, 3, 5, 6, 8],
};

function dieElement(value: number): HTMLElement {
    const die = document.createElement('div');
    die.className = 'evo-die';
    die.setAttribute('role', 'img');
    die.setAttribute('aria-label', String(value));
    for (const cell of PIPS[value] ?? []) {
        const pip = document.createElement('span');
        pip.className = 'evo-pip';
        pip.style.gridArea = `${Math.floor(cell / 3) + 1} / ${(cell % 3) + 1}`;
        die.appendChild(pip);
    }
    return die;
}

// The dice of the food bank roll: they appear over the middle of the table, stay one second, and vanish.
// The values come from the server (foodBankRolled). The client never rolls.
// @see docs/spec/11-frontend.md ("Animations")
export class DiceTray {
    constructor(
        private readonly motion: Motion,
        private readonly anchor: () => HTMLElement | null,
    ) {
    }

    // `over` is the element the dice appear over (default: the middle of the table).
    // `outcome` gives the tray a green or red ring (Running: escaped or not).
    async show(dice: number[], bonus: number, over?: HTMLElement | null, outcome?: 'good' | 'bad'): Promise<void> {
        if (!this.motion.enabled() || dice.length === 0) {
            return;
        }
        const tray = document.createElement('div');
        tray.className = 'evo-dice-tray';
        if (outcome !== undefined) {
            tray.classList.add(`evo-dice-${outcome}`);
        }
        dice.forEach((value) => tray.appendChild(dieElement(value)));
        if (bonus > 0) {
            const extra = document.createElement('span');
            extra.className = 'evo-dice-bonus';
            extra.textContent = `+${bonus}`;
            tray.appendChild(extra);
        }
        this.place(tray, over ?? this.anchor());
        this.motion.layer().appendChild(tray);

        const base = 'translate(-50%, -50%)';
        try {
            await tray.animate([
                { opacity: 0, transform: `${base} scale(0.5)` },
                { opacity: 1, transform: `${base} scale(1)` },
            ], { duration: ANIMATION_MS.diceAppear, easing: EASING.diceAppear, fill: 'forwards' }).finished;
            await this.motion.wait(ANIMATION_MS.diceHold);
            await tray.animate([
                { opacity: 1, transform: `${base} scale(1)` },
                { opacity: 0, transform: `${base} scale(0.5)` },
            ], { duration: ANIMATION_MS.diceVanish, easing: EASING.diceVanish, fill: 'forwards' }).finished;
        } finally {
            tray.remove();
        }
    }

    // Over the middle of the table, or over the middle of the screen when that is out of sight.
    private place(tray: HTMLElement, over: HTMLElement | null): void {
        const rect = over?.getBoundingClientRect();
        const inView = rect !== undefined
            && rect.bottom > 0 && rect.top < window.innerHeight && rect.right > 0 && rect.left < window.innerWidth;
        const x = inView && rect !== undefined ? rect.left + rect.width / 2 : window.innerWidth / 2;
        const y = inView && rect !== undefined ? rect.top + rect.height / 2 : window.innerHeight / 2;
        tray.style.left = `${x}px`;
        tray.style.top = `${y}px`;
    }
}
