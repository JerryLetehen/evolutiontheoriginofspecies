// @see docs/spec/08-localization.md
export class CardArt {
    // The loaded pictures are kept, so the browser keeps them decoded.
    private readonly kept: HTMLImageElement[] = [];

    constructor(
        private readonly imgRoot: string,
        private readonly locale: string = 'en',
    ) {
    }

    front(cardType: string): string | null {
        return cardType === 'blank' ? null : `${this.imgRoot}cards/${this.locale}/${cardType}.png`;
    }

    token(kind: 'red' | 'blue' | 'fat'): string {
        return `${this.imgRoot}tokens/${kind}.svg`;
    }

    back(): string {
        return `${this.imgRoot}cards/card_back.png`;
    }

    // Loads and decodes the card pictures at once, so a flying card never waits for its picture
    // (a late picture shows as a blink). A failed picture is ignored here; the card shows without it.
    // @see docs/spec/11-frontend.md ("Animations")
    preload(cardTypes: readonly string[]): void {
        const urls = [
            this.back(),
            this.token('red'), this.token('blue'), this.token('fat'),
            ...cardTypes.map((type) => this.front(type)).filter((url): url is string => url !== null),
        ];
        for (const url of urls) {
            const img = new Image();
            img.src = url;
            this.kept.push(img);
            img.decode().catch(() => undefined);
        }
    }
}
