// Small DOM helpers. A view creates its elements once and only changes what differs.
// @see docs/spec/11-frontend.md

export interface View {
    readonly el: HTMLElement;
}

export function create<K extends keyof HTMLElementTagNameMap>(tag: K, className = ''): HTMLElementTagNameMap[K] {
    const el = document.createElement(tag);
    if (className !== '') {
        el.className = className;
    }
    return el;
}

export function setText(node: Node, text: string): void {
    if (node.textContent !== text) {
        node.textContent = text;
    }
}

export function setAttr(el: Element, name: string, value: string | null): void {
    if (value === null) {
        if (el.hasAttribute(name)) {
            el.removeAttribute(name);
        }
        return;
    }
    if (el.getAttribute(name) !== value) {
        el.setAttribute(name, value);
    }
}

export function setClass(el: Element, name: string, on: boolean): void {
    if (el.classList.contains(name) !== on) {
        el.classList.toggle(name, on);
    }
}

export function setBackground(el: HTMLElement, url: string | null): void {
    const wanted = url === null ? '' : `url("${url}")`;
    if (el.style.backgroundImage !== wanted) {
        el.style.backgroundImage = wanted;
    }
}

// Makes the element children of `parent` exactly `wanted`, in that order.
// Moves only what is out of place. The parent must hold no other element children.
export function placeChildren(parent: Element, wanted: readonly Element[]): void {
    wanted.forEach((el, i) => {
        const at = parent.children[i];
        if (at !== el) {
            parent.insertBefore(el, at ?? null);
        }
    });
    while (parent.children.length > wanted.length) {
        (parent.lastElementChild as Element).remove();
    }
}

// Keeps one view per key. A view lives as long as its key stays in the data.
export class ViewList<V extends View> {
    private views = new Map<string, V>();

    // `arrange` may add fixed elements around the views (the table puts the center between the seats).
    constructor(
        private readonly parent: HTMLElement,
        private readonly make: (key: string) => V,
        private readonly arrange: (els: HTMLElement[]) => Element[] = (els) => els,
    ) {
    }

    sync<D>(items: readonly D[], keyOf: (item: D) => string, update: (view: V, item: D) => void): void {
        const next = new Map<string, V>();
        for (const item of items) {
            const key = keyOf(item);
            const view = this.views.get(key) ?? this.make(key);
            update(view, item);
            next.set(key, view);
        }
        this.views = next;
        placeChildren(this.parent, this.arrange([...next.values()].map((v) => v.el)));
    }

    values(): V[] {
        return [...this.views.values()];
    }
}
