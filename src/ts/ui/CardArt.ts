// @see docs/spec/08-localization.md
export class CardArt {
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

    // The two animals on the Symbiosis card. Both files are 128 x 128, so they show at the same size.
    symbiosisRole(role: 'symbiont' | 'protected'): string {
        return `${this.imgRoot}symbiosis/${role === 'symbiont' ? 'crocodile' : 'bird'}.png`;
    }

    back(): string {
        return `${this.imgRoot}cards/card_back.png`;
    }
}
