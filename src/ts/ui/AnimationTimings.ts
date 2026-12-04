// All animation lengths in one place. Change a number, then run `npm run build:ts`.
// Times are in milliseconds. Raise a number to make that animation slower.
// @see docs/spec/11-frontend.md ("Animations")

// Multiplies every time below. 1 = as written. 0.5 = twice as fast. 2 = twice as slow.
export const SPEED_FACTOR = 1;

const t = (ms: number): number => Math.round(ms * SPEED_FACTOR);

export const ANIMATION_MS = {
    // Dice (food bank roll, Running): appear, stay, vanish.
    diceAppear: t(500),
    diceHold: t(2000),
    diceVanish: t(500),

    // A played card flies from the hand (or a hand pile) to where it lands.
    cardFlight: t(1100),

    // A food token flies to an animal.
    tokenFlight: t(900),
    // Grazing: a red token flies from the middle to the Grazing card and fades out there.
    grazingFlight: t(1000),
    // A token of a new food bank pops in. Each token waits `bankPopStep` after the one before,
    // but the whole row never takes longer than `bankPopTotal`.
    bankPop: t(440),
    bankPopStep: t(120),
    bankPopTotal: t(1000),

    // A dying animal: each card flies to the discard pile. The next card starts `deathStagger` later.
    deathFlight: t(1000),
    deathStagger: t(140),
    // But all the cards of one player (an extinction) never start more than this far apart.
    deathStaggerTotal: t(2000),
    // The animals that stay slide together to close the gap.
    rowSlide: t(600),

    // The attack arrow: it grows from the attacker to the target, stays at least `attackHold`
    // (counted from when it is fully drawn) before the next step of the attack is shown, swings to a new
    // target (Mimicry), and fades when the attack is over.
    attackDraw: t(800),
    attackHold: t(1200),
    attackRetarget: t(600),
    attackFade: t(400),

    // Dealing: every player's cards leave the deck at the same time. Inside one player's deal,
    // the next card starts `dealGap` after the one before.
    dealFlight: t(1000),
    dealGap: t(200),
};
