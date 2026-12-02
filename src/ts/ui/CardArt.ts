/**
 * Card art paths (docs/spec/08-localization.md, Card faces). The server picks the art language
 * (Infrastructure/Text/CardArtLocale) only from folders that hold every card, and falls back to en.
 * Files with no text are shared: img/cards/card_back.png.
 */
export class CardArt {
    constructor(
        private readonly imgRoot: string,
        private readonly locale: string = 'en',
    ) {
    }

    /** URL of a card front, or null for a card with no art (the old blank card). */
    front(cardType: string): string | null {
        return cardType === 'blank' ? null : `${this.imgRoot}cards/${this.locale}/${cardType}.png`;
    }

    back(): string {
        return `${this.imgRoot}cards/card_back.png`;
    }
}
