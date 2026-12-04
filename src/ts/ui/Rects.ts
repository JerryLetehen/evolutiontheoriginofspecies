// Where an element is, in the units of the table's own CSS.
// BGA zooms the whole game area on a narrow screen (game_interface_width.min), and browsers disagree on what
// getBoundingClientRect returns inside a zoom. Positions we write back into the table (link strips,
// lines, the attack arrow) must use the BGA reader. Game.ts sets it. The default is for tests and the preview.
// @see docs/spec/11-frontend.md ("Zoom on a phone")
type RectReader = (el: Element) => DOMRect;

let reader: RectReader = (el) => el.getBoundingClientRect();

export function setLogicalRectReader(next: RectReader): void {
    reader = next;
}

export function logicalRect(el: Element): DOMRect {
    return reader(el);
}
