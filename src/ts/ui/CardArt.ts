/**
 * Card art paths. English only for now (docs/spec/08-localization.md). When other languages come,
 * this is the one place that picks img/cards/<locale>/ and falls back to en/.
 */
export class CardArt {
    constructor(private readonly imgRoot: string) {
    }

    /** URL of a card front, or null for the blank filler card (no art). */
    front(cardType: string): string | null {
        return cardType === 'blank' ? null : `${this.imgRoot}cards/en/${cardType}.png`;
    }

    back(): string {
        return `${this.imgRoot}cards/card_back.png`;
    }
}
