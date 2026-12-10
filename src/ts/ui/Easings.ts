// Easings from https://easings.net, as CSS values. Bounce and elastic have no cubic-bezier, so they are not here.
// The overshoot ones (Back) go past the end: do not use them for a cut (clip-path).
// @see docs/spec/11-frontend.md ("Animations")
export const EASINGS = {
    linear: 'linear',
    easeInSine: 'cubic-bezier(0.12, 0, 0.39, 0)',
    easeOutSine: 'cubic-bezier(0.61, 1, 0.88, 1)',
    easeInOutSine: 'cubic-bezier(0.37, 0, 0.63, 1)',
    easeInCubic: 'cubic-bezier(0.32, 0, 0.67, 0)',
    easeOutCubic: 'cubic-bezier(0.33, 1, 0.68, 1)',
    easeInOutCubic: 'cubic-bezier(0.65, 0, 0.35, 1)',
    easeInQuint: 'cubic-bezier(0.64, 0, 0.78, 0)',
    easeOutQuint: 'cubic-bezier(0.22, 1, 0.36, 1)',
    easeInOutQuint: 'cubic-bezier(0.83, 0, 0.17, 1)',
    easeOutExpo: 'cubic-bezier(0.16, 1, 0.3, 1)',
    easeInOutExpo: 'cubic-bezier(0.87, 0, 0.13, 1)',
    easeOutBack: 'cubic-bezier(0.34, 1.56, 0.64, 1)',
    easeInOutBack: 'cubic-bezier(0.68, -0.6, 0.32, 1.6)',
} as const;

// The easing of each animation, in one place. Change a name, then run `npm run build:ts`.
// The names of the animations are the same as in ANIMATION_MS (AnimationTimings.ts).
export const EASING = {
    diceAppear: EASINGS.easeInOutCubic,
    diceVanish: EASINGS.easeInOutCubic,
    cardFlight: EASINGS.easeInOutCubic,
    tokenFlight: EASINGS.easeInOutCubic,
    grazingFlight: EASINGS.easeInOutCubic,
    bankPop: EASINGS.easeInOutCubic,
    deathFlight: EASINGS.easeInOutCubic,
    rowSlide: EASINGS.easeInOutCubic,
    attackDraw: EASINGS.easeInOutCubic,
    attackRetarget: EASINGS.easeInOutCubic,
    dealFlight: EASINGS.easeInOutCubic,
} as const;
