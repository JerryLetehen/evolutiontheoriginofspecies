import { CardArt } from './CardArt';
import { TableScene } from './TableScene';
import { TableInput } from './TableTypes';

// Dev check: build a fresh scene from the same state and compare it to the live scene.
// A difference means an update missed something. Turn it on in the browser console with
// localStorage.setItem('evo_debug', '1'). It never changes the live scene.
// @see docs/spec/11-frontend.md
export function driftCheckEnabled(): boolean {
    try {
        return window.localStorage.getItem('evo_debug') === '1';
    } catch {
        return false;
    }
}

// Measured values (strip places, lane height, line paths) differ by design, so they are cleared first.
function normalized(root: HTMLElement): HTMLElement {
    const copy = root.cloneNode(true) as HTMLElement;
    copy.querySelectorAll<HTMLElement>('.evo-lanes').forEach((el) => el.removeAttribute('style'));
    copy.querySelectorAll<HTMLElement>('.evo-link-strip').forEach((el) => {
        el.style.removeProperty('left');
        el.style.removeProperty('top');
    });
    copy.querySelectorAll('.evo-link-lines').forEach((el) => el.replaceChildren());
    copy.querySelectorAll('.evo-field').forEach((el) => el.classList.remove('evo-overflow'));
    return copy;
}

// Class order does not matter, only the set.
function sortedClasses(value: string): string {
    return value.split(/\s+/).filter(Boolean).sort().join(' ');
}

function firstDifference(a: Element, b: Element, path: string): string | null {
    const here = `${path}/${a.tagName.toLowerCase()}${a.className && typeof a.className === 'string' ? `.${a.className.split(' ').join('.')}` : ''}`;
    if (a.tagName !== b.tagName || a.attributes.length !== b.attributes.length) {
        return `${here}: tag or attribute count`;
    }
    for (const attr of Array.from(a.attributes)) {
        const mine = attr.name === 'class' ? sortedClasses(attr.value) : attr.value;
        const fresh = attr.name === 'class' ? sortedClasses(b.getAttribute('class') ?? '') : b.getAttribute(attr.name);
        if (mine !== fresh) {
            return `${here}: attribute ${attr.name} is "${mine}", fresh scene has "${fresh}"`;
        }
    }
    if (a.children.length !== b.children.length) {
        return `${here}: ${a.children.length} children, fresh scene has ${b.children.length}`;
    }
    if (a.children.length === 0 && a.textContent !== b.textContent) {
        return `${here}: text "${a.textContent}", fresh scene has "${b.textContent}"`;
    }
    for (let i = 0; i < a.children.length; i++) {
        const found = firstDifference(a.children[i], b.children[i], here);
        if (found !== null) {
            return found;
        }
    }
    return null;
}

export function findDrift(live: HTMLElement, input: TableInput, art: CardArt): string | null {
    const probe = document.createElement('div');
    new TableScene(probe, art).sync(input, false);
    const a = normalized(live);
    const b = normalized(probe);
    if (a.children.length !== b.children.length) {
        return `table has ${a.children.length} parts, fresh scene has ${b.children.length}`;
    }
    for (let i = 0; i < a.children.length; i++) {
        const found = firstDifference(a.children[i], b.children[i], '');
        if (found !== null) {
            return found;
        }
    }
    return null;
}
