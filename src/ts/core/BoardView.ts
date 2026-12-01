/*
 * View model of the table, and the one place that changes it.
 * No BGA, no DOM here, so this file can be tested and reused on other platforms
 * (docs/spec/05-architecture.md, Portability).
 */

export interface TraitState {
    cardId: number;
    cardType: string;
    traitId: string;
    face: FaceId;
    used: boolean;
    fat: boolean;
}

export interface AnimalState {
    id: number;
    ownerId: number;
    position: number;
    red: number;
    blue: number;
    foodNeed: number;
    /** FED by a used trait this turn (Hibernation). Cleared when the next turn starts. */
    fedByTrait: boolean;
    traits: TraitState[];
}

export interface LinkState {
    cardId: number;
    cardType: string;
    traitId: string;
    face: FaceId;
    /** For Symbiosis: the symbiont. */
    animalA: number;
    animalB: number;
    /** Drawn with an arrow from A to B (Symbiosis). */
    directed: boolean;
}

export interface BoardState {
    turnNo: number;
    firstPlayerId: number;
    foodBank: number;
    /** Players who passed in the current phase. */
    passed: number[];
    lastTurn: boolean;
    animals: AnimalState[];
    /** Animals that ate a Poisonous animal this turn. */
    poisoned: number[];
    /** Pairwise traits, in the order played. */
    links: LinkState[];
    deckCount: number;
    handCounts: { [playerId: number]: number };
    discardCounts: { [playerId: number]: number };
    /** The current player's hand. Empty for spectators. */
    hand: HandCard[];
}

/** Client side twins of the domain events. Same facts, no text. */
export type BoardEvent =
    | { type: 'turnStarted'; turnNo: number; firstPlayerId: number }
    | { type: 'playerPassed'; playerId: number }
    | { type: 'foodBankRolled'; size: number }
    | { type: 'animalPlayed'; playerId: number; animalId: number; position: number }
    | { type: 'traitPlayed'; playerId: number; animalId: number; trait: TraitState; foodNeed: number }
    | { type: 'pairTraitPlayed'; playerId: number; link: LinkState }
    | { type: 'foodShared'; animalId: number; red: boolean; toFat: boolean; foodBank: number }
    | { type: 'foodDestroyed'; foodBank: number }
    | { type: 'tokenStolen'; pirateId: number; cardId: number; victimId: number; red: boolean; outcome: string }
    | { type: 'animalHibernated'; animalId: number; cardId: number }
    | { type: 'foodTaken'; animalId: number; foodBank: number; toFat: boolean }
    | { type: 'attackStarted'; attackerId: number }
    | {
        type: 'defenseUsed'; animalId: number; ownerId: number; cardId: number; cardUsed: boolean;
        droppedCardId: number; foodNeed: number; attackerId: number; blueGained: number; fatGained: number;
    }
    | { type: 'animalEaten'; attackerId: number; victimId: number; victimOwnerId: number; blueGained: number; fatGained: number }
    | { type: 'attackerPoisoned'; animalId: number }
    | { type: 'scavengerFed'; animalId: number; toFat: boolean }
    | { type: 'fatUsed'; animalId: number; count: number }
    | { type: 'animalDied'; ownerId: number; animalId: number }
    | { type: 'cardsDealt'; playerId: number; handCount: number; deckCount: number; cards: HandCard[] }
    | { type: 'lastTurnStarted' };

export function fromSnapshot(data: EvolutionTheOriginofSpeciesGamedatas): BoardState {
    return {
        turnNo: data.board.turnNo,
        firstPlayerId: data.board.firstPlayerId,
        foodBank: data.board.foodBank,
        passed: [...data.board.passed],
        lastTurn: data.board.lastTurn,
        animals: data.board.animals.map((a) => ({
            ...a,
            fedByTrait: Boolean(a.fedByTrait),
            traits: a.traits.map((t) => ({ ...t, fat: Boolean(t.fat) })),
        })),
        poisoned: [...(data.board.poisoned ?? [])],
        links: (data.board.links ?? []).map((l) => ({ ...l, directed: Boolean(l.directed) })),
        deckCount: data.deckCount,
        handCounts: { ...data.handCounts },
        discardCounts: { ...data.discardCounts },
        hand: data.hand.map((c) => ({ ...c })),
    };
}

export function isFed(animal: AnimalState): boolean {
    return animal.fedByTrait || animal.red + animal.blue >= animal.foodNeed;
}

/** Marks one trait card as used this turn (drawn turned). */
function useCard(animal: AnimalState, cardId: number): AnimalState {
    return { ...animal, traits: animal.traits.map((t) => (t.cardId === cardId ? { ...t, used: true } : t)) };
}

export function animalsOf(state: BoardState, playerId: number): AnimalState[] {
    return state.animals
        .filter((a) => a.ownerId === playerId)
        .sort((a, b) => a.position - b.position);
}

function findAnimal(state: BoardState, animalId: number): AnimalState | undefined {
    return state.animals.find((a) => a.id === animalId);
}

/** Links of one animal, in the order played. */
export function linksOf(state: BoardState, animalId: number): LinkState[] {
    return state.links.filter((l) => l.animalA === animalId || l.animalB === animalId);
}

/**
 * An animal leaves the table: its card, its trait cards and its pairwise cards go to the owner's
 * discard pile, like Board::removeAnimal.
 */
function removeAnimal(state: BoardState, animalId: number, ownerId: number): BoardState {
    const animal = findAnimal(state, animalId);
    const links = linksOf(state, animalId);
    const cards = (animal ? 1 + animal.traits.length : 1) + links.length;
    // Close the gap in the owner's row, like Board::removeAnimal, so places stay 1..n.
    const rest = state.animals.filter((a) => a.id !== animalId);
    const rank = new Map(
        rest.filter((a) => a.ownerId === animal?.ownerId)
            .sort((x, y) => x.position - y.position)
            .map((a, i) => [a.id, i + 1]),
    );
    return {
        ...state,
        animals: rest.map((a) => (rank.has(a.id) ? { ...a, position: rank.get(a.id) as number } : a)),
        poisoned: state.poisoned.filter((id) => id !== animalId),
        links: state.links.filter((l) => !links.includes(l)),
        discardCounts: { ...state.discardCounts, [ownerId]: (state.discardCounts[ownerId] ?? 0) + cards },
    };
}

export function fatTokens(animal: AnimalState): number {
    return animal.traits.filter((t) => t.traitId === 'fat_tissue' && t.fat).length;
}

/** Same order as Animal::receive on the server: the first empty Fat Tissue gets the token. */
function storeFat(animal: AnimalState, count: number): AnimalState {
    let left = count;
    const traits = animal.traits.map((t) => {
        if (left > 0 && t.traitId === 'fat_tissue' && !t.fat) {
            left--;
            return { ...t, fat: true };
        }
        return t;
    });
    return { ...animal, traits };
}

/** Same order as Animal::useFat on the server: the last filled Fat Tissue first. */
function useFat(animal: AnimalState, count: number): AnimalState {
    let left = count;
    const traits = [...animal.traits];
    for (let i = traits.length - 1; i >= 0 && left > 0; i--) {
        if (traits[i].traitId === 'fat_tissue' && traits[i].fat) {
            traits[i] = { ...traits[i], fat: false };
            left--;
        }
    }
    return { ...animal, traits, blue: animal.blue + count };
}

function updateAnimal(state: BoardState, animalId: number, change: (a: AnimalState) => AnimalState): BoardState {
    return { ...state, animals: state.animals.map((a) => (a.id === animalId ? change(a) : a)) };
}

/** A card leaves the player's hand (only the current player sees which one). */
function leaveHand(state: BoardState, playerId: number, cardId: number): BoardState {
    return {
        ...state,
        handCounts: { ...state.handCounts, [playerId]: Math.max(0, (state.handCounts[playerId] ?? 0) - 1) },
        hand: state.hand.filter((c) => c.id !== cardId),
    };
}

export function applyEvent(state: BoardState, event: BoardEvent): BoardState {
    switch (event.type) {
        case 'turnStarted':
            // The draw phase of the previous turn removed all food tokens and turned used traits back.
            return {
                ...state,
                turnNo: event.turnNo,
                firstPlayerId: event.firstPlayerId,
                foodBank: 0,
                passed: [],
                poisoned: [],
                animals: state.animals.map((a) => ({
                    ...a,
                    red: 0,
                    blue: 0,
                    fedByTrait: false,
                    traits: a.traits.map((t) => ({ ...t, used: false })),
                })),
            };
        case 'playerPassed':
            return state.passed.includes(event.playerId)
                ? state
                : { ...state, passed: [...state.passed, event.playerId] };
        case 'foodBankRolled':
            // The bank is filled when the feeding phase opens, so the pass flags start again.
            return { ...state, foodBank: event.size, passed: [] };
        case 'animalPlayed': {
            // Same renumbering as Board::addAnimal: the row becomes 1..n by order, with a gap at the
            // new animal's place. Use the rank, not the stored number: a dead animal can leave a gap.
            const rank = new Map(animalsOf(state, event.playerId).map((a, i) => [a.id, i + 1]));
            const moved = state.animals.map((a) => {
                const place = rank.get(a.id);
                return place === undefined ? a : { ...a, position: place >= event.position ? place + 1 : place };
            });
            const added: AnimalState = {
                id: event.animalId, ownerId: event.playerId, position: event.position, red: 0, blue: 0, foodNeed: 1, fedByTrait: false, traits: [],
            };
            return { ...leaveHand(state, event.playerId, event.animalId), animals: [...moved, added] };
        }
        case 'traitPlayed':
            return updateAnimal(
                leaveHand(state, event.playerId, event.trait.cardId),
                event.animalId,
                (a) => ({ ...a, foodNeed: event.foodNeed, traits: [...a.traits, { ...event.trait }] }),
            );
        case 'pairTraitPlayed':
            return { ...leaveHand(state, event.playerId, event.link.cardId), links: [...state.links, { ...event.link }] };
        case 'foodShared':
            return {
                ...updateAnimal(state, event.animalId, (a) => {
                    if (event.toFat) {
                        return storeFat(a, 1);
                    }
                    return event.red ? { ...a, red: a.red + 1 } : { ...a, blue: a.blue + 1 };
                }),
                foodBank: event.foodBank,
            };
        case 'foodDestroyed':
            return { ...state, foodBank: event.foodBank };
        case 'tokenStolen': {
            const robbed = updateAnimal(state, event.victimId, (a) => (event.red ? { ...a, red: a.red - 1 } : { ...a, blue: a.blue - 1 }));
            return updateAnimal(robbed, event.pirateId, (a) => {
                const used = useCard(a, event.cardId);
                if (event.outcome === 'fat') {
                    return storeFat(used, 1);
                }
                return event.outcome === 'food' ? { ...used, blue: used.blue + 1 } : used;
            });
        }
        case 'animalHibernated':
            return updateAnimal(state, event.animalId, (a) => ({ ...useCard(a, event.cardId), fedByTrait: true }));
        case 'foodTaken':
            return {
                ...updateAnimal(state, event.animalId, (a) => (event.toFat ? storeFat(a, 1) : { ...a, red: a.red + 1 })),
                foodBank: event.foodBank,
            };
        case 'fatUsed':
            return updateAnimal(state, event.animalId, (a) => useFat(a, event.count));
        case 'attackStarted':
            // The attack uses the Carnivorous for the turn, whatever the result.
            return updateAnimal(state, event.attackerId, (a) => ({
                ...a,
                traits: a.traits.map((t) => (t.traitId === 'carnivorous' ? { ...t, used: true } : t)),
            }));
        case 'defenseUsed': {
            // Generic: turn the defense card, drop a card, feed the attacker. No trait names here.
            const dropped = event.droppedCardId > 0;
            const defended = updateAnimal(state, event.animalId, (a) => ({
                ...a,
                foodNeed: event.foodNeed,
                traits: a.traits
                    .filter((t) => t.cardId !== event.droppedCardId)
                    .map((t) => (t.cardId === event.cardId && event.cardUsed ? { ...t, used: true } : t)),
            }));
            const withDiscard = dropped
                ? {
                    ...defended,
                    links: defended.links.filter((l) => l.cardId !== event.droppedCardId),
                    discardCounts: { ...defended.discardCounts, [event.ownerId]: (defended.discardCounts[event.ownerId] ?? 0) + 1 },
                }
                : defended;
            return updateAnimal(withDiscard, event.attackerId, (a) => storeFat({ ...a, blue: a.blue + event.blueGained }, event.fatGained));
        }
        case 'animalEaten':
            return updateAnimal(
                removeAnimal(state, event.victimId, event.victimOwnerId),
                event.attackerId,
                (a) => storeFat({
                    ...a,
                    blue: a.blue + event.blueGained,
                    traits: a.traits.map((t) => (t.traitId === 'carnivorous' ? { ...t, used: true } : t)),
                }, event.fatGained),
            );
        case 'attackerPoisoned':
            return state.poisoned.includes(event.animalId)
                ? state
                : { ...state, poisoned: [...state.poisoned, event.animalId] };
        case 'scavengerFed':
            return updateAnimal(state, event.animalId, (a) => (event.toFat ? storeFat(a, 1) : { ...a, blue: a.blue + 1 }));
        case 'animalDied':
            return removeAnimal(state, event.animalId, event.ownerId);
        case 'cardsDealt':
            return {
                ...state,
                deckCount: event.deckCount,
                handCounts: { ...state.handCounts, [event.playerId]: event.handCount },
                hand: [...state.hand, ...event.cards],
            };
        case 'lastTurnStarted':
            return { ...state, lastTurn: true };
    }
}
