// A card that flies. It has two faces, so it can turn over on the way.
// @see docs/spec/11-frontend.md ("Animations")

export interface GhostLook {
    // Picture of the front face, or null for the blank dev card.
    frontUrl: string | null;
    backUrl: string;
    startFace: 'front' | 'back';
    // Turn over during the flight, so the other face is up on arrival.
    flip: boolean;
    // The front shows its bottom trait: the picture is turned 180 degrees on arrival.
    bottom: boolean;
}

export interface Ghost {
    el: HTMLElement;
    inner: HTMLElement;
    art: HTMLElement;
}

export function buildGhost(look: GhostLook, width: number, height: number): Ghost {
    const el = document.createElement('div');
    el.className = 'evo-ghost';
    el.style.width = `${width}px`;
    el.style.height = `${height}px`;

    const inner = document.createElement('div');
    inner.className = 'evo-ghost-inner';

    const front = document.createElement('div');
    front.className = 'evo-ghost-face evo-ghost-front';
    const art = document.createElement('div');
    art.className = 'evo-ghost-art';
    if (look.frontUrl === null) {
        art.classList.add('evo-card-blank');
    } else {
        art.style.backgroundImage = `url("${look.frontUrl}")`;
    }
    front.appendChild(art);

    const back = document.createElement('div');
    back.className = 'evo-ghost-face evo-ghost-back';
    back.style.backgroundImage = `url("${look.backUrl}")`;

    inner.append(front, back);
    el.appendChild(inner);
    return { el, inner, art };
}

// Angles (degrees, around the vertical axis) the inner box turns from and to.
export function turnAngles(look: GhostLook): [number, number] {
    const from = look.startFace === 'front' ? 0 : 180;
    return [from, look.flip ? from + 180 : from];
}

// Cut the bottom of the card, from `fromHeight` to `toHeight` (pixels of the full card height). The cut is on the
// two faces, so it turns with the card. A cut on the outer box would stay still while the card turns in 3D, and it
// would clip the parts that come closer to the viewer. `hold` (0 to 1) is the share of the flight before the cut moves.
export function cutAnimations(ghost: Ghost, fullHeight: number, fromHeight: number, toHeight: number, timing: KeyframeAnimationOptions, hold = 0): Animation[] {
    const clip = (h: number): string => `inset(0 0 ${Math.max(fullHeight - h, 0)}px 0)`;
    const frames: Keyframe[] = [
        { clipPath: clip(fromHeight), offset: 0 },
        { clipPath: clip(fromHeight), offset: hold },
        { clipPath: clip(toHeight), offset: 1 },
    ];
    return Array.from(ghost.inner.children).map((face) => (face as HTMLElement).animate(frames, timing));
}
