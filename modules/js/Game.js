/*
 * View model of the table, and the one place that changes it.
 * No BGA, no DOM here, so this file can be tested and reused on other platforms
 * (docs/spec/05-architecture.md, Portability).
 */
function fromSnapshot(data) {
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
function isFed(animal) {
    return animal.fedByTrait || animal.red + animal.blue >= animal.foodNeed;
}
/** Marks one trait card as used this turn (drawn turned). */
function useCard(animal, cardId) {
    return { ...animal, traits: animal.traits.map((t) => (t.cardId === cardId ? { ...t, used: true } : t)) };
}
function animalsOf(state, playerId) {
    return state.animals
        .filter((a) => a.ownerId === playerId)
        .sort((a, b) => a.position - b.position);
}
function findAnimal(state, animalId) {
    return state.animals.find((a) => a.id === animalId);
}
/** Links of one animal, in the order played. */
function linksOf(state, animalId) {
    return state.links.filter((l) => l.animalA === animalId || l.animalB === animalId);
}
/**
 * An animal leaves the table: its card, its trait cards and its pairwise cards go to the owner's
 * discard pile, like Board::removeAnimal.
 */
function removeAnimal(state, animalId, ownerId) {
    const animal = findAnimal(state, animalId);
    const links = linksOf(state, animalId);
    const cards = (animal ? 1 + animal.traits.length : 1) + links.length;
    // Close the gap in the owner's row, like Board::removeAnimal, so places stay 1..n.
    const rest = state.animals.filter((a) => a.id !== animalId);
    const rank = new Map(rest.filter((a) => a.ownerId === animal?.ownerId)
        .sort((x, y) => x.position - y.position)
        .map((a, i) => [a.id, i + 1]));
    return {
        ...state,
        animals: rest.map((a) => (rank.has(a.id) ? { ...a, position: rank.get(a.id) } : a)),
        poisoned: state.poisoned.filter((id) => id !== animalId),
        links: state.links.filter((l) => !links.includes(l)),
        discardCounts: { ...state.discardCounts, [ownerId]: (state.discardCounts[ownerId] ?? 0) + cards },
    };
}
function fatTokens(animal) {
    return animal.traits.filter((t) => t.traitId === 'fat_tissue' && t.fat).length;
}
/** Same order as Animal::receive on the server: the first empty Fat Tissue gets the token. */
function storeFat(animal, count) {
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
function useFat(animal, count) {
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
function updateAnimal(state, animalId, change) {
    return { ...state, animals: state.animals.map((a) => (a.id === animalId ? change(a) : a)) };
}
/** A card leaves the player's hand (only the current player sees which one). */
function leaveHand(state, playerId, cardId) {
    return {
        ...state,
        handCounts: { ...state.handCounts, [playerId]: Math.max(0, (state.handCounts[playerId] ?? 0) - 1) },
        hand: state.hand.filter((c) => c.id !== cardId),
    };
}
function applyEvent(state, event) {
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
            const added = {
                id: event.animalId, ownerId: event.playerId, position: event.position, red: 0, blue: 0, foodNeed: 1, fedByTrait: false, traits: [],
            };
            return { ...leaveHand(state, event.playerId, event.animalId), animals: [...moved, added] };
        }
        case 'traitPlayed':
            return updateAnimal(leaveHand(state, event.playerId, event.trait.cardId), event.animalId, (a) => ({ ...a, foodNeed: event.foodNeed, traits: [...a.traits, { ...event.trait }] }));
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
            return updateAnimal(removeAnimal(state, event.victimId, event.victimOwnerId), event.attackerId, (a) => storeFat({
                ...a,
                blue: a.blue + event.blueGained,
                traits: a.traits.map((t) => (t.traitId === 'carnivorous' ? { ...t, used: true } : t)),
            }, event.fatGained));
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

/**
 * Trait names for buttons and labels. One literal _() per name, so the translation tool finds them.
 * Same list as modules/php/Infrastructure/Text/TraitNames.php.
 */
function traitName(traitId) {
    switch (traitId) {
        case 'carnivorous': return _('Carnivorous');
        case 'fat_tissue': return _('Fat Tissue');
        case 'high_body_weight': return _('High Body Weight');
        case 'burrowing': return _('Burrowing');
        case 'sharp_vision': return _('Sharp Vision');
        case 'camouflage': return _('Camouflage');
        case 'swimming': return _('Swimming');
        case 'running': return _('Running');
        case 'mimicry': return _('Mimicry');
        case 'tail_loss': return _('Tail Loss');
        case 'poisonous': return _('Poisonous');
        case 'grazing': return _('Grazing');
        case 'piracy': return _('Piracy');
        case 'scavenger': return _('Scavenger');
        case 'hibernation_ability': return _('Hibernation Ability');
        case 'parasite': return _('Parasite');
        case 'communication': return _('Communication');
        case 'cooperation': return _('Cooperation');
        case 'symbiosis': return _('Symbiosis');
        default: return traitId;
    }
}

/**
 * PHP state: AttackResponse. The owner of the attacked animal picks the next defense. Every usable
 * defense must be used, so there is no "use no defense" button. Only the order is the owner's choice.
 * The input comes from the defense kind, not from the trait: 'none' is a button, 'animal' is a tap on
 * a highlighted animal, 'trait' is a tap on a highlighted trait of the attacked animal.
 * One defense with a pick: the picks show at once. Several defenses: a button each, then the pick.
 */
class AttackResponse {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
        this.active = false;
        this.options = { attackerId: 0, targetId: 0, defenses: [] };
        /** The defense whose pick is shown, or null for the button list. */
        this.picking = null;
    }
    onEnteringState(args, isCurrentPlayerActive) {
        this.active = isCurrentPlayerActive;
        this.options = {
            attackerId: Number(args.attackerId),
            targetId: Number(args.targetId),
            defenses: (args.defenses ?? []).map((d) => ({ ...d, cardId: Number(d.cardId), choices: d.choices.map(Number) })),
        };
        this.reset();
    }
    onLeavingState() {
        this.active = false;
        this.game.clearInput();
    }
    reset() {
        const { defenses } = this.options;
        this.picking = defenses.length === 1 && defenses[0].kind !== 'none' ? defenses[0] : null;
        this.show();
    }
    defend(defense, choice) {
        this.game.send('actDefend', { traitId: defense.traitId, choice }, () => this.reset());
    }
    show() {
        if (!this.active) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        const marks = { [this.options.attackerId]: 'attacker' };
        let traits = [];
        const picking = this.picking;
        if (picking !== null) {
            const name = traitName(picking.traitId);
            if (picking.kind === 'animal') {
                picking.choices.forEach((id) => { marks[id] = 'place'; });
                this.bga.statusBar.setTitle(_('${you} must choose the animal the attack goes to (${trait})').replace('${trait}', name));
            }
            else {
                traits = picking.choices;
                this.bga.statusBar.setTitle(_('${you} must choose a trait to drop (${trait})').replace('${trait}', name));
            }
            if (this.options.defenses.length > 1) {
                this.bga.statusBar.addActionButton(_('Cancel'), () => { this.picking = null; this.show(); }, { color: 'secondary' });
            }
        }
        else {
            this.bga.statusBar.setTitle(_('${you} must choose which defense to use first'));
            this.options.defenses.forEach((d) => {
                const label = _('Use ${trait}').replace('${trait}', traitName(d.traitId));
                this.bga.statusBar.addActionButton(label, () => {
                    if (d.kind === 'none') {
                        this.defend(d, d.choices[0]);
                    }
                    else {
                        this.picking = d;
                        this.show();
                    }
                });
            });
        }
        this.game.setInput({ cards: false, selectedCardId: null, animals: marks, selectedAnimalId: this.options.targetId, slots: false, traits }, {
            onAnimalClick: (id) => {
                if (picking?.kind === 'animal' && picking.choices.includes(id)) {
                    this.defend(picking, id);
                }
            },
            onTraitClick: (cardId) => {
                if (picking?.kind === 'trait' && picking.choices.includes(cardId)) {
                    this.defend(picking, cardId);
                }
            },
        });
    }
}

/**
 * PHP state: Development. Tap a card in your hand, then choose how to play it:
 * - as an animal: tap the place in your row (before, between or after your animals),
 * - as a trait: tap the animal it goes on,
 * - as a pairwise trait: tap the first animal, then the second (for Symbiosis the first is the symbiont).
 */
class Development {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
        this.active = false;
        this.mustPlay = false;
        this.targets = {};
        this.pairTargets = {};
        /** Pairwise trait: the first animal already picked. */
        this.pairFirst = null;
        this.selectedCardId = null;
        this.placingFace = null;
        /** Choosing where the new animal goes in my row. */
        this.placingAnimal = false;
    }
    onEnteringState(args, isCurrentPlayerActive) {
        this.active = isCurrentPlayerActive;
        this.mustPlay = Boolean(args.mustPlay);
        this.targets = args._private?.traitTargets ?? {};
        this.pairTargets = args._private?.pairTargets ?? {};
        this.pairFirst = null;
        this.selectedCardId = null;
        this.placingFace = null;
        this.placingAnimal = false;
        this.show();
    }
    onLeavingState() {
        this.active = false;
        this.game.clearInput();
    }
    onCardClick(cardId) {
        this.selectedCardId = this.selectedCardId === cardId ? null : cardId;
        this.placingFace = null;
        this.pairFirst = null;
        this.placingAnimal = false;
        this.show();
    }
    onSlotClick(position) {
        const cardId = this.selectedCardId;
        if (cardId === null || !this.placingAnimal) {
            return;
        }
        this.game.send('actPlayAnimal', { cardId, position }, () => this.show());
    }
    /** With no animals there is only one place, so the card is played at once. */
    playAsAnimal(cardId) {
        if (this.game.myAnimalCount() === 0) {
            this.game.send('actPlayAnimal', { cardId, position: 1 }, () => this.show());
            return;
        }
        this.placingAnimal = true;
        this.show();
    }
    onAnimalClick(animalId) {
        const cardId = this.selectedCardId;
        const face = this.placingFace;
        if (cardId === null || face === null) {
            return;
        }
        if (this.isPair(cardId, face)) {
            if (this.pairFirst === null) {
                if (this.pairStarts(cardId, face).includes(animalId)) {
                    this.pairFirst = animalId;
                    this.show();
                }
            }
            else if (this.pairEnds(cardId, face, this.pairFirst).includes(animalId)) {
                const first = this.pairFirst;
                this.game.send('actPlayPairTrait', { cardId, animalId: first, partnerId: animalId, face }, () => {
                    this.pairFirst = null;
                    this.show();
                });
            }
            return;
        }
        if (this.faceTargets(cardId, face).includes(animalId)) {
            this.game.send('actPlayTrait', { cardId, animalId, face }, () => this.show());
        }
    }
    faceTargets(cardId, face) {
        return (this.targets[cardId]?.[face] ?? []).map(Number);
    }
    isPair(cardId, face) {
        return this.pairTargets[cardId]?.[face] !== undefined;
    }
    pairStarts(cardId, face) {
        return Object.keys(this.pairTargets[cardId]?.[face] ?? {}).map(Number);
    }
    pairEnds(cardId, face, first) {
        return (this.pairTargets[cardId]?.[face]?.[first] ?? []).map(Number);
    }
    isDirected(cardId, face) {
        const info = this.game.cardInfo(cardId);
        return Boolean(face === 'top' ? info?.topDirected : info?.bottomDirected);
    }
    show() {
        if (!this.active) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        const marks = {};
        const cardId = this.selectedCardId;
        if (cardId !== null && this.placingAnimal) {
            this.bga.statusBar.setTitle(_('${you} must choose a place for the animal'));
            this.bga.statusBar.addActionButton(_('Cancel'), () => {
                this.placingAnimal = false;
                this.show();
            }, { color: 'secondary' });
        }
        else if (cardId !== null && this.placingFace !== null && this.isPair(cardId, this.placingFace)) {
            const face = this.placingFace;
            const first = this.pairFirst;
            const directed = this.isDirected(cardId, face);
            if (first === null) {
                this.pairStarts(cardId, face).forEach((id) => { marks[id] = 'place'; });
                this.bga.statusBar.setTitle(directed
                    ? _('${you} must choose the symbiont (the animal that protects)')
                    : _('${you} must choose the first animal'));
            }
            else {
                this.pairEnds(cardId, face, first).forEach((id) => { marks[id] = 'place'; });
                this.bga.statusBar.setTitle(directed
                    ? _('${you} must choose the animal it protects')
                    : _('${you} must choose the second animal'));
            }
            this.bga.statusBar.addActionButton(_('Cancel'), () => {
                this.placingFace = null;
                this.pairFirst = null;
                this.show();
            }, { color: 'secondary' });
        }
        else if (cardId !== null && this.placingFace !== null) {
            const face = this.placingFace;
            this.faceTargets(cardId, face).forEach((id) => { marks[id] = 'place'; });
            this.bga.statusBar.setTitle(_('${you} must choose an animal'));
            this.bga.statusBar.addActionButton(_('Cancel'), () => {
                this.placingFace = null;
                this.show();
            }, { color: 'secondary' });
        }
        else if (cardId !== null) {
            this.bga.statusBar.addActionButton(_('Play as animal'), () => this.playAsAnimal(cardId));
            const info = this.game.cardInfo(cardId);
            ['top', 'bottom'].forEach((face) => {
                const traitId = info?.[face] ?? null;
                if (traitId !== null && (this.faceTargets(cardId, face).length > 0 || this.pairStarts(cardId, face).length > 0)) {
                    this.bga.statusBar.addActionButton(_('Play ${trait}').replace('${trait}', traitName(traitId)), () => {
                        this.placingFace = face;
                        this.show();
                    });
                }
            });
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCardClick(cardId), { color: 'secondary' });
        }
        else if (this.mustPlay) {
            // No Pass button: a player with no animals must play a card first (open-questions.md, item 38).
            this.bga.statusBar.setTitle(_('You have no animals: choose a card to play'));
        }
        else {
            this.bga.statusBar.addActionButton(_('Pass'), () => this.game.send('actPass', {}, () => this.show()), {
                color: 'alert',
                confirm: this.game.hand().length > 0 ? _('Pass and play no more cards this turn?') : undefined,
            });
        }
        const choosing = this.placingFace !== null || this.placingAnimal;
        this.game.setInput({ cards: !choosing, selectedCardId: cardId, animals: marks, selectedAnimalId: this.pairFirst, slots: this.placingAnimal }, {
            onCardClick: (id) => this.onCardClick(id),
            onAnimalClick: (id) => this.onAnimalClick(id),
            onSlotClick: (position) => this.onSlotClick(position),
        });
    }
}

/**
 * PHP state: Feeding. Tap a highlighted animal of yours. If it has one move, it happens at once.
 * If it has more (take food, store fat, attack, use fat), buttons let you choose.
 * Attack and Piracy: then tap the animal to attack or rob.
 * Grazing, Piracy and Hibernation are free: the turn goes on, and the server sends the choices again.
 */
class Feeding {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
        this.active = false;
        this.options = { animalIds: [], attacks: {}, fat: {}, canPass: false, grazing: [], piracy: {}, hibernation: [] };
        /** The animal the player tapped. */
        this.picked = null;
        this.mode = 'idle';
    }
    onEnteringState(args, isCurrentPlayerActive) {
        this.active = isCurrentPlayerActive;
        this.options = {
            animalIds: (args.animalIds ?? []).map(Number),
            attacks: args.attacks ?? {},
            fat: args.fat ?? {},
            canPass: Boolean(args.canPass),
            grazing: (args.grazing ?? []).map(Number),
            piracy: args.piracy ?? {},
            hibernation: (args.hibernation ?? []).map(Number),
        };
        this.reset();
    }
    onLeavingState() {
        this.active = false;
        this.game.clearInput();
    }
    attackTargets(attackerId) {
        return (this.options.attacks[attackerId] ?? []).map(Number);
    }
    piracyVictims(pirateId) {
        return (this.options.piracy[pirateId] ?? []).map(Number);
    }
    maxFat(animalId) {
        return Number(this.options.fat[animalId] ?? 0);
    }
    /** Everything this animal can do now. */
    choices(animalId) {
        const out = [];
        if (this.options.animalIds.includes(animalId)) {
            out.push({
                label: this.game.isAnimalFed(animalId) ? _('Store as fat') : _('Take food'),
                run: () => this.game.send('actTakeFood', { animalId }, () => this.reset()),
            });
        }
        if (this.attackTargets(animalId).length > 0) {
            out.push({
                label: _('Attack'),
                color: 'alert',
                run: () => {
                    this.picked = animalId;
                    this.mode = 'target';
                    this.show();
                },
            });
        }
        if (this.options.grazing.includes(animalId)) {
            out.push({
                label: _('Use Grazing (destroy 1 red token)'),
                free: true,
                run: () => this.game.send('actGraze', { animalId }, () => this.reset()),
            });
        }
        if (this.piracyVictims(animalId).length > 0) {
            out.push({
                label: _('Use Piracy'),
                free: true,
                run: () => {
                    this.picked = animalId;
                    this.mode = 'pirate';
                    this.show();
                },
            });
        }
        if (this.options.hibernation.includes(animalId)) {
            out.push({
                label: _('Use Hibernation'),
                free: true,
                run: () => this.game.send('actHibernate', { animalId }, () => this.reset()),
            });
        }
        for (let count = 1; count <= this.maxFat(animalId); count++) {
            out.push({
                label: _('Use ${count} fat').replace('${count}', String(count)),
                run: () => this.game.send('actUseFat', { animalId, count }, () => this.reset()),
            });
        }
        return out;
    }
    /**
     * Free actions straight in the status bar, so they are found without tapping an animal.
     * Grazing: one button, any grazing animal will do (all red tokens are the same).
     * Piracy and Hibernation: a button only when one animal can do it; with more, tap the animal.
     */
    freeActionButtons() {
        const grazer = this.options.grazing[0];
        if (grazer !== undefined) {
            // Uses left in this feeding turn: one per unused Grazing, never more than the tokens in the bank.
            const left = Math.min(this.options.grazing.length, this.game.foodBank());
            this.bga.statusBar.addActionButton(_('Use Grazing (${count} left)').replace('${count}', String(left)), () => this.game.send('actGraze', { animalId: grazer }, () => this.reset()));
        }
        const pirates = Object.keys(this.options.piracy).map(Number).filter((id) => this.piracyVictims(id).length > 0);
        if (pirates.length === 1) {
            this.bga.statusBar.addActionButton(_('Use Piracy'), () => {
                this.picked = pirates[0];
                this.mode = 'pirate';
                this.show();
            });
        }
        if (this.options.hibernation.length === 1) {
            const sleeper = this.options.hibernation[0];
            this.bga.statusBar.addActionButton(_('Use Hibernation'), () => this.game.send('actHibernate', { animalId: sleeper }, () => this.reset()));
        }
    }
    reset() {
        this.picked = null;
        this.mode = 'idle';
        this.show();
    }
    onAnimalClick(animalId) {
        if (this.mode === 'target' && this.picked !== null) {
            if (this.attackTargets(this.picked).includes(animalId)) {
                this.game.send('actAttack', { attackerId: this.picked, targetId: animalId }, () => this.reset());
            }
            return;
        }
        if (this.mode === 'pirate' && this.picked !== null) {
            if (this.piracyVictims(this.picked).includes(animalId)) {
                this.game.send('actPirate', { pirateId: this.picked, victimId: animalId }, () => this.reset());
            }
            return;
        }
        const choices = this.choices(animalId);
        // A free action (Grazing, Piracy, Hibernation) never runs on a bare tap: it always shows its button.
        if (choices.length === 1 && !choices[0].free) {
            choices[0].run();
        }
        else if (choices.length > 1) {
            this.picked = animalId;
            this.mode = 'choose';
            this.show();
        }
    }
    show() {
        if (!this.active) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        const marks = {};
        const picked = this.picked;
        if (this.mode === 'target' && picked !== null) {
            this.attackTargets(picked).forEach((id) => { marks[id] = 'target'; });
            this.bga.statusBar.setTitle(_('${you} must choose an animal to attack'));
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.reset(), { color: 'secondary' });
        }
        else if (this.mode === 'pirate' && picked !== null) {
            marks[picked] = 'attacker';
            this.piracyVictims(picked).forEach((id) => { marks[id] = 'target'; });
            this.bga.statusBar.setTitle(_('${you} must choose an animal to steal a token from'));
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.reset(), { color: 'secondary' });
        }
        else if (this.mode === 'choose' && picked !== null) {
            marks[picked] = 'attacker';
            this.choices(picked).forEach((c) => this.bga.statusBar.addActionButton(c.label, c.run, { color: c.color ?? 'primary' }));
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.reset(), { color: 'secondary' });
        }
        else {
            this.options.animalIds.forEach((id) => { marks[id] = 'feed'; });
            Object.keys(this.options.fat).map(Number).forEach((id) => { marks[id] = 'feed'; });
            [...this.options.grazing, ...this.options.hibernation, ...Object.keys(this.options.piracy).map(Number)]
                .forEach((id) => { marks[id] = marks[id] ?? 'feed'; });
            Object.keys(this.options.attacks).map(Number).forEach((id) => {
                if (this.attackTargets(id).length > 0) {
                    marks[id] = 'attacker';
                }
            });
            this.freeActionButtons();
            const closing = this.options.animalIds.length > 0
                || Object.keys(this.options.fat).length > 0
                || Object.values(this.options.attacks).some((t) => t.length > 0);
            this.bga.statusBar.setTitle(closing
                ? _('${you} must feed an animal or attack')
                : _('${you} may use a trait or pass'));
            if (this.options.canPass) {
                const hasMoves = Object.keys(marks).length > 0;
                this.bga.statusBar.addActionButton(_('Pass'), () => this.game.send('actPass', {}, () => this.reset()), {
                    color: 'alert',
                    confirm: hasMoves ? _('Pass and make no more moves this phase?') : undefined,
                });
            }
        }
        this.game.setInput({ cards: false, selectedCardId: null, animals: marks, selectedAnimalId: picked, slots: false }, { onAnimalClick: (id) => this.onAnimalClick(id) });
    }
}

/**
 * PHP state: ShareFood. A pick about food passed on by pairwise traits:
 * - order: a button per trait, "Use Communication first" / "Use Cooperation first";
 * - animal: tap the animal that gets the red token (Communication, too few tokens in the bank).
 */
class ShareFood {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
        this.active = false;
        this.options = { kind: 'animal', fromAnimalId: 0, animalIds: [], traitIds: [] };
    }
    onEnteringState(args, isCurrentPlayerActive) {
        this.active = isCurrentPlayerActive;
        this.options = {
            kind: args.kind === 'order' ? 'order' : 'animal',
            fromAnimalId: Number(args.fromAnimalId),
            animalIds: (args.animalIds ?? []).map(Number),
            traitIds: args.traitIds ?? [],
        };
        this.show();
    }
    onLeavingState() {
        this.active = false;
        this.game.clearInput();
    }
    show() {
        if (!this.active) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        const marks = {};
        if (this.options.kind === 'order') {
            this.bga.statusBar.setTitle(_('${you} must choose which trait to use first'));
            this.options.traitIds.forEach((traitId) => {
                this.bga.statusBar.addActionButton(_('Use ${trait} first').replace('${trait}', traitName(traitId)), () => this.game.send('actShareOrder', { traitId }, () => this.show()));
            });
        }
        else {
            this.bga.statusBar.setTitle(_('${you} must choose which animal gets the red token'));
            this.options.animalIds.forEach((id) => { marks[id] = 'feed'; });
        }
        this.game.setInput({ cards: false, selectedCardId: null, animals: marks, selectedAnimalId: this.options.fromAnimalId, slots: false }, {
            onAnimalClick: (animalId) => {
                if (this.options.kind === 'animal' && this.options.animalIds.includes(animalId)) {
                    this.game.send('actShareFood', { animalId }, () => this.show());
                }
            },
        });
    }
}

/**
 * Card art paths (docs/spec/08-localization.md, Card faces). The server picks the art language
 * (Infrastructure/Text/CardArtLocale) only from folders that hold every card, and falls back to en.
 * Files with no text are shared: img/cards/card_back.png.
 */
class CardArt {
    constructor(imgRoot, locale = 'en') {
        this.imgRoot = imgRoot;
        this.locale = locale;
    }
    /** URL of a card front, or null for a card with no art (the old blank card). */
    front(cardType) {
        return cardType === 'blank' ? null : `${this.imgRoot}cards/${this.locale}/${cardType}.png`;
    }
    back() {
        return `${this.imgRoot}cards/card_back.png`;
    }
}

/**
 * Our part of the BGA player panels (top right on desktop, above the game on phones):
 * cards in hand, cards in the discard pile, the first player marker.
 * A player who passed in the current phase gets a grayed panel.
 * The score on the panel is BGA's own counter, set by the server (live score).
 */
class PanelView {
    constructor(bga, playerIds) {
        this.bga = bga;
        this.slots = new Map();
        playerIds.forEach((id) => {
            const slot = document.createElement('div');
            slot.className = 'evo-panel';
            this.bga.playerPanels.getElement(id).appendChild(slot);
            this.slots.set(id, slot);
        });
    }
    render(board) {
        this.slots.forEach((slot, id) => {
            const first = board.firstPlayerId === id
                ? `<span class="evo-panel-first" title="${_('First player')}">${_('First player')}</span>`
                : '';
            slot.innerHTML = `
                <span class="evo-panel-item" title="${_('Cards in hand')}">${_('Hand')} <b>${board.handCounts[id] ?? 0}</b></span>
                <span class="evo-panel-item" title="${_('Cards in the discard pile')}">${_('Discard')} <b>${board.discardCounts[id] ?? 0}</b></span>
                ${first}`;
            if (board.passed.includes(id)) {
                this.bga.gameui.disablePlayerPanel(id);
            }
            else {
                this.bga.gameui.enablePlayerPanel(id);
            }
        });
    }
}

/*
 * Where pairwise links go under a row of animals (docs/spec/11-frontend.md, Pairwise links).
 * Screen-only math, no DOM and no rules, so it can be tested on its own.
 */
function entryKey(cardId, animalId) {
    return `${cardId}:${animalId}`;
}
/**
 * Lanes: each link, in the order played, takes the highest lane where its span does not overlap a link
 * already there. Spans that only touch at one animal may share a lane, because their lines enter that
 * animal at different points (left partners on the left side, right partners on the right).
 * Entry points: the lines into one animal are spread along its bottom edge, ordered by where the partner is.
 */
function layoutRow(order, links) {
    const place = new Map(order.map((id, i) => [id, i]));
    const span = (l) => {
        const a = place.get(l.animalA) ?? 0;
        const b = place.get(l.animalB) ?? 0;
        return a < b ? [a, b] : [b, a];
    };
    const lanes = [];
    const placed = new Map();
    for (const link of links) {
        const [from, to] = span(link);
        let lane = lanes.findIndex((taken) => taken.every(([f, t]) => to <= f || from >= t));
        if (lane < 0) {
            lane = lanes.length;
            lanes.push([]);
        }
        lanes[lane].push([from, to]);
        placed.set(link.cardId, { lane });
    }
    const entries = new Map();
    for (const animalId of order) {
        const mine = links.filter((l) => l.animalA === animalId || l.animalB === animalId);
        const me = place.get(animalId) ?? 0;
        const partnerPlace = (l) => place.get(l.animalA === animalId ? l.animalB : l.animalA) ?? 0;
        const lane = (l) => placed.get(l.cardId)?.lane ?? 0;
        // Left partners on the left, right partners on the right. On each side the line of a deeper
        // lane enters farther from its partner, so it does not cross the horizontal of a shallower one.
        mine.sort((x, y) => {
            const xRight = partnerPlace(x) > me ? 1 : 0;
            const yRight = partnerPlace(y) > me ? 1 : 0;
            if (xRight !== yRight) {
                return xRight - yRight;
            }
            const byLane = xRight === 0 ? lane(x) - lane(y) : lane(y) - lane(x);
            return byLane || x.cardId - y.cardId;
        });
        mine.forEach((l, index) => entries.set(entryKey(l.cardId, animalId), { index, count: mine.length }));
    }
    return { lanes: lanes.length, links: placed, entries };
}

const NO_SELECTION = {
    cards: false, selectedCardId: null, animals: {}, selectedAnimalId: null, slots: false,
};
/** Player names are typed by users, so never put them into HTML unescaped. */
function escapeHtml(text) {
    return text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}
/** Only hex colors from BGA are used in styles. Anything else falls back to black. */
function safeColor(color) {
    return /^[0-9a-fA-F]{6}$/.test(color) ? color : '000000';
}
/**
 * Text label with the trait name under each trait strip. Off for now (owner, 2026-11-27): the art
 * already shows the name. The name stays in the title and aria-label, so screen readers still read it.
 */
const SHOW_TRAIT_NAMES = false;
/** Line color per pairwise trait (docs/spec/11-frontend.md, Pairwise links). Screen data only. */
const LINK_COLORS = {
    communication: '#3b7dd8',
    cooperation: '#2e8b57',
    symbiosis: '#d4a017',
};
const LINK_DEFAULT_COLOR = '#555555';
/** Space between two lanes, and under the last one. */
const LANE_GAP = 4;
const SVG_NS = 'http://www.w3.org/2000/svg';
function linkColor(traitId) {
    return LINK_COLORS[traitId] ?? LINK_DEFAULT_COLOR;
}
/** Card types are ids from our own catalog: letters, digits and underscores only. */
function safeType(type) {
    return /^[a-z0-9_]+$/.test(type) ? type : 'blank';
}
/**
 * Draws the whole table into one root element. Phone first (docs/spec/11-frontend.md):
 * rows wrap or scroll, every target is a tap target, and nothing needs hover.
 * One click listener on the root reads data attributes, so re-rendering never loses handlers.
 * Every player sees every card the same way up (docs/spec/11-frontend.md, Orientation).
 */
class TableView {
    constructor(root, art, handlers) {
        this.root = root;
        this.art = art;
        /** Links of the last render, per player row, for the layout pass and window resizes. */
        this.lastInput = null;
        this.zoom = document.createElement('div');
        this.zoom.className = 'evo-zoom';
        this.zoom.hidden = true;
        document.body.appendChild(this.zoom);
        this.zoom.addEventListener('click', () => { this.zoom.hidden = true; });
        window.addEventListener('resize', () => this.layoutLinks());
        this.root.addEventListener('click', (event) => {
            const target = event.target;
            const slot = target.closest('[data-slot]');
            if (slot) {
                handlers.onSlotClick(Number(slot.dataset.slot));
                return;
            }
            const trait = target.closest('[data-trait-card-id]');
            if (trait && trait.classList.contains('evo-selectable')) {
                handlers.onTraitClick(Number(trait.dataset.traitCardId));
                return;
            }
            const card = target.closest('[data-card-id]');
            if (card && card.classList.contains('evo-selectable')) {
                handlers.onCardClick(Number(card.dataset.cardId));
                return;
            }
            const animal = target.closest('[data-animal-id]');
            if (animal && animal.classList.contains('evo-selectable')) {
                handlers.onAnimalClick(Number(animal.dataset.animalId));
                return;
            }
            // Not a move: tap a trait (or any card) to see it big. Works the same on touch and mouse.
            const zoomable = target.closest('[data-zoom-type]');
            if (zoomable) {
                this.showZoom(zoomable.dataset.zoomType ?? 'blank', zoomable.dataset.zoomFace === 'bottom');
            }
        });
    }
    render(input) {
        const { board } = input;
        this.lastInput = input;
        this.root.innerHTML = `
            ${this.arrowDefs()}
            ${this.info(board)}
            <div class="evo-players">
                ${input.seats.map((p) => this.player(input, p)).join('')}
            </div>
            ${input.meId === null ? '' : this.hand(input)}
        `;
        this.layoutLinks();
    }
    /** One arrowhead per link color, shared by every row (Symbiosis points at the protected animal). */
    arrowDefs() {
        const colors = [...Object.entries(LINK_COLORS), ['default', LINK_DEFAULT_COLOR]];
        const markers = colors.map(([id, color]) => `
            <marker id="evo-arrow-${id}" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="4" markerHeight="4" orient="auto-start-reverse">
                <path d="M0,0 L10,5 L0,10 z" fill="${color}"></path>
            </marker>`).join('');
        return `<svg class="evo-arrow-defs" width="0" height="0" aria-hidden="true"><defs>${markers}</defs></svg>`;
    }
    /**
     * Second pass after the HTML is in the page: puts each link strip in its lane, centered between its
     * animals, and draws the lines (sideways to under each animal, then up to its bottom edge).
     */
    layoutLinks() {
        const input = this.lastInput;
        if (input === null) {
            return;
        }
        this.root.querySelectorAll('.evo-row-inner').forEach((inner) => {
            const playerId = Number(inner.dataset.rowPlayer);
            const animals = animalsOf(input.board, playerId);
            const ids = new Set(animals.map((a) => a.id));
            const links = input.board.links.filter((l) => ids.has(l.animalA) && ids.has(l.animalB));
            const lanesBox = inner.querySelector('.evo-lanes');
            const svg = inner.querySelector('.evo-link-lines');
            if (links.length === 0 || lanesBox === null || svg === null) {
                return;
            }
            const layout = layoutRow(animals.map((a) => a.id), links);
            const base = inner.getBoundingClientRect();
            const boxes = new Map();
            inner.querySelectorAll('.evo-animal[data-animal-id]').forEach((el) => {
                boxes.set(Number(el.dataset.animalId), el.getBoundingClientRect());
            });
            const firstStrip = lanesBox.querySelector('[data-link-card-id]');
            const stripH = firstStrip?.offsetHeight ?? 20;
            const stripW = firstStrip?.offsetWidth ?? 64;
            const laneH = stripH + LANE_GAP;
            lanesBox.style.height = `${layout.lanes * laneH + LANE_GAP}px`;
            const lanesTop = lanesBox.getBoundingClientRect().top - base.top;
            const paths = [];
            for (const link of links) {
                const a = boxes.get(link.animalA);
                const b = boxes.get(link.animalB);
                const strip = lanesBox.querySelector(`[data-link-card-id="${link.cardId}"]`);
                if (!a || !b || !strip) {
                    continue;
                }
                const lane = layout.links.get(link.cardId)?.lane ?? 0;
                const entryX = (animalId, box) => {
                    const slot = layout.entries.get(entryKey(link.cardId, animalId)) ?? { index: 0, count: 1 };
                    return box.left - base.left + ((slot.index + 1) * box.width) / (slot.count + 1);
                };
                const xa = entryX(link.animalA, a);
                const xb = entryX(link.animalB, b);
                const center = (a.left + a.width / 2 + b.left + b.width / 2) / 2 - base.left;
                const top = LANE_GAP + lane * laneH;
                strip.style.left = `${center - stripW / 2}px`;
                strip.style.top = `${top}px`;
                const y = lanesTop + top + stripH / 2;
                const color = linkColor(link.traitId);
                const marker = LINK_COLORS[link.traitId] ? link.traitId : 'default';
                const line = (x, box, arrow) => `<path d="M${center},${y} H${x} V${box.bottom - base.top + 2}" stroke="${color}"${arrow ? ` marker-end="url(#evo-arrow-${marker})"` : ''}></path>`;
                paths.push(line(xa, a, false), line(xb, b, link.directed));
            }
            svg.innerHTML = paths.join('');
        });
    }
    showZoom(type, bottom) {
        const url = this.art.front(safeType(type));
        if (url === null) {
            return;
        }
        this.zoom.innerHTML = `<div class="evo-zoom-card${bottom ? ' evo-face-bottom' : ''}" style="background-image: url('${url}')"></div>`;
        this.zoom.hidden = false;
    }
    info(board) {
        const lastTurn = board.lastTurn ? `<span class="evo-last-turn">${_('Last turn')}</span>` : '';
        return `
            <div class="evo-info">
                <span>${_('Turn')} <b>${board.turnNo}</b></span>
                <span class="evo-food-bank">${_('Food bank')} <b id="evo-food-bank">${board.foodBank}</b></span>
                <span>${_('Deck')} <b id="evo-deck-count">${board.deckCount}</b></span>
                ${lastTurn}
            </div>`;
    }
    player(input, p) {
        const { board } = input;
        const animals = animalsOf(board, p.id);
        // Hand, discard and first player are in the BGA player panels (PanelView).
        const passed = board.passed.includes(p.id) ? `<span class="evo-passed">${_('Passed')}</span>` : '';
        const me = input.meId === p.id ? ' evo-me' : '';
        const slots = input.selection.slots && input.meId === p.id;
        const body = slots
            ? this.rowWithSlots(animals, input)
            : animals.length === 0
                ? `<div class="evo-empty">${_('No animals')}</div>`
                : animals.map((a) => this.animal(a, input)).join('');
        const ids = new Set(animals.map((a) => a.id));
        const links = board.links.filter((l) => ids.has(l.animalA) && ids.has(l.animalB));
        const lanes = links.length === 0
            ? ''
            : `<div class="evo-lanes">${links.map((l) => this.linkStrip(l, input.selection.traits ?? [])).join('')}</div>
               <svg class="evo-link-lines" xmlns="${SVG_NS}" aria-hidden="true"></svg>`;
        return `
            <div class="evo-player${me}" data-player-id="${p.id}">
                <div class="evo-player-head" style="border-color: #${safeColor(p.color)}">
                    <b style="color: #${safeColor(p.color)}">${escapeHtml(p.name)}</b>
                    ${passed}
                </div>
                <div class="evo-row">
                    <div class="evo-row-inner" data-row-player="${p.id}">
                        <div class="evo-animals">${body}</div>
                        ${lanes}
                    </div>
                </div>
            </div>`;
    }
    /** A pairwise card: its chosen face, as a strip in a lane under the row. Placed by layoutLinks. */
    linkStrip(l, selectable) {
        const type = safeType(l.cardType);
        const url = this.art.front(type);
        const face = l.face === 'bottom' ? ' evo-face-bottom' : '';
        const pick = selectable.includes(l.cardId) ? ' evo-selectable' : '';
        const name = traitName(l.traitId);
        const picture = url === null ? `<span class="evo-trait-name">${name}</span>` : `<div class="evo-strip-art${face}" style="background-image: url('${url}')"></div>`;
        return `
            <div class="evo-trait evo-link-strip${pick}" data-link-card-id="${l.cardId}" data-trait-card-id="${l.cardId}"
                 data-zoom-type="${type}" data-zoom-face="${l.face}" title="${name}" aria-label="${name}"
                 style="border-color: ${linkColor(l.traitId)}">
                ${picture}
            </div>`;
    }
    /** My row with a place marker before, between and after the animals. Positions are 1-based. */
    rowWithSlots(animals, input) {
        const slot = (position) => `<div class="evo-slot" data-slot="${position}" role="button" aria-label="${_('Put the animal here')}">+</div>`;
        const parts = [slot(1)];
        animals.forEach((a, i) => {
            parts.push(this.animal(a, input), slot(i + 2));
        });
        return parts.join('');
    }
    animal(a, input) {
        const { selection, board } = input;
        const classes = ['evo-animal'];
        if (isFed(a)) {
            classes.push('evo-fed');
        }
        const mark = selection.animals[a.id];
        if (mark) {
            classes.push('evo-selectable', `evo-mark-${mark}`);
        }
        if (selection.selectedAnimalId === a.id) {
            classes.push('evo-selected');
        }
        const poisoned = board.poisoned.includes(a.id)
            ? `<div class="evo-poisoned" title="${_('Will die of poison')}">☠</div>`
            : '';
        const tokens = [
            ...Array(a.red).fill(`<span class="evo-token evo-token-red" title="${_('Red food token (from the food bank)')}" aria-hidden="true"></span>`),
            ...Array(a.blue).fill(`<span class="evo-token evo-token-blue" title="${_('Blue food token (from a trait)')}" aria-hidden="true"></span>`),
        ].join('');
        const label = `${a.red + a.blue}/${a.foodNeed}`;
        // Traits sit above the animal, the newest on top (owner decision, 2026-11-27).
        return `
            <div class="evo-animal-stack">
                ${[...a.traits].reverse().map((t) => this.traitStrip(t, selection.traits ?? [])).join('')}
                <div class="${classes.join(' ')}" data-animal-id="${a.id}" role="button"
                     aria-label="${_('Animal')} ${label}">
                    <div class="evo-tokens">${tokens}</div>
                    ${poisoned}
                    <div class="evo-food-label">${label}</div>
                </div>
            </div>`;
    }
    /** The visible strip of a trait card: its chosen trait. A bottom face is the card turned 180 degrees. */
    traitStrip(t, selectable) {
        const type = safeType(t.cardType);
        const url = this.art.front(type);
        const face = t.face === 'bottom' ? ' evo-face-bottom' : '';
        const used = t.used ? ' evo-used' : '';
        const pick = selectable.includes(t.cardId) ? ' evo-selectable' : '';
        const fat = t.traitId === 'fat_tissue' && t.fat
            ? `<span class="evo-token evo-token-fat" title="${_('Fat token: can become food later')}" aria-label="${_('Fat')}"></span>`
            : '';
        const picture = url === null ? '' : `<div class="evo-strip-art${face}" style="background-image: url('${url}')"></div>`;
        const name = traitName(t.traitId);
        const label = SHOW_TRAIT_NAMES || url === null ? `<span class="evo-trait-name">${name}</span>` : '';
        return `
            <div class="evo-trait${used}${pick}" data-trait-card-id="${t.cardId}" data-zoom-type="${type}" data-zoom-face="${t.face}" title="${name}" aria-label="${name}">
                ${picture}
                ${label}
                ${fat}
            </div>`;
    }
    hand(input) {
        const { hand } = input.board;
        const cards = hand.length === 0
            ? `<div class="evo-empty">${_('No cards')}</div>`
            : hand.map((c) => {
                const type = safeType(c.type);
                const classes = ['evo-card'];
                if (input.selection.cards) {
                    classes.push('evo-selectable');
                }
                if (input.selection.selectedCardId === c.id) {
                    classes.push('evo-selected');
                }
                const url = this.art.front(type);
                const face = url === null
                    ? `<span class="evo-card-label">${_('Blank card')}</span>`
                    : '';
                const style = url === null ? '' : ` style="background-image: url('${url}')"`;
                const blank = url === null ? ' evo-card-blank' : '';
                return `<div class="${classes.join(' ')}${blank}" data-card-id="${c.id}" data-zoom-type="${type}" role="button"${style}>${face}</div>`;
            }).join('');
        return `
            <div class="evo-hand-area">
                <div class="evo-hand-title">${_('My hand')}</div>
                <div class="evo-hand">${cards}</div>
            </div>`;
    }
}

class Game {
    constructor(bga) {
        this.cardTypes = {};
        this.seats = [];
        this.meId = null;
        this.selection = NO_SELECTION;
        this.input = {};
        this.bga = bga;
        // One state class per PHP state that needs client code. The name is the PHP class name.
        this.bga.states.register('Development', new Development(this, bga));
        this.bga.states.register('Feeding', new Feeding(this, bga));
        this.bga.states.register('AttackResponse', new AttackResponse(this, bga));
        this.bga.states.register('ShareFood', new ShareFood(this, bga));
        // Uncomment to log every state change in the browser console. Remove before production.
        // this.bga.states.logger = console.log;
    }
    /**
     * Builds the interface from the server snapshot (getAllDatas in Game.php).
     * Called at game start and after every page refresh.
     */
    setup(gamedatas) {
        this.board = fromSnapshot(gamedatas);
        this.cardTypes = gamedatas.cardTypes ?? {};
        this.meId = this.bga.players.isCurrentPlayerSpectator() ? null : this.bga.players.getCurrentPlayerId();
        this.seats = this.seatOrder(gamedatas);
        this.panels = new PanelView(this.bga, this.seats.map((p) => p.id));
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', '<div id="evo-table"></div>');
        this.view = new TableView(document.getElementById('evo-table'), new CardArt(this.bga.images.getImgUrl(), gamedatas.cardArtLocale ?? 'en'), {
            onCardClick: (cardId) => this.input.onCardClick?.(cardId),
            onAnimalClick: (animalId) => this.input.onAnimalClick?.(animalId),
            onSlotClick: (position) => this.input.onSlotClick?.(position),
            onTraitClick: (cardId) => this.input.onTraitClick?.(cardId),
        });
        this.render();
        this.setupNotifications();
    }
    /** Opponents first, in turn order after me. Me last, at the bottom (docs/spec/11-frontend.md). */
    seatOrder(gamedatas) {
        const order = gamedatas.playerorder.map(Number);
        const start = this.meId === null ? -1 : order.indexOf(this.meId);
        const rotated = start < 0 ? order : [...order.slice(start + 1), ...order.slice(0, start + 1)];
        return rotated.map((id) => {
            const p = gamedatas.players[id];
            return { id, name: p.name, color: p.color };
        });
    }
    ///////////////////////////////////////////////////
    //// Used by the state classes
    setInput(selection, input) {
        this.selection = selection;
        this.input = input;
        this.render();
    }
    clearInput() {
        this.setInput(NO_SELECTION, {});
    }
    /**
     * Sends a move. Clears the highlights and buttons at once, so nothing stays clickable while the
     * server answers and its notifications redraw the table. If the server refuses the move,
     * onRefused runs so the state can show its choices again.
     */
    send(action, args, onRefused) {
        this.clearInput();
        this.bga.statusBar.removeActionButtons();
        this.bga.actions.performAction(action, args).catch(() => onRefused());
    }
    hand() {
        return this.board.hand;
    }
    /** Red tokens in the food bank now. */
    foodBank() {
        return this.board.foodBank;
    }
    /** How many animals I have. */
    myAnimalCount() {
        return this.meId === null ? 0 : this.board.animals.filter((a) => a.ownerId === this.meId).length;
    }
    /** Is the animal on the table FED right now? */
    isAnimalFed(animalId) {
        const a = this.board.animals.find((x) => x.id === animalId);
        return a !== undefined && isFed(a);
    }
    /** Static data of the card in my hand with this id. */
    cardInfo(cardId) {
        const card = this.board.hand.find((c) => c.id === cardId);
        return card ? this.cardTypes[card.type] : undefined;
    }
    ///////////////////////////////////////////////////
    //// Notifications. Each notif_<name> matches a bga->notify->all('<name>') call on the server.
    setupNotifications() {
        this.bga.notifications.setupPromiseNotifications({
        // logger: console.log,
        });
    }
    async notif_turnStarted(args) {
        this.dispatch({ type: 'turnStarted', turnNo: args.turn_no, firstPlayerId: Number(args.first_player_id) });
    }
    async notif_playerPassed(args) {
        this.dispatch({ type: 'playerPassed', playerId: Number(args.player_id) });
    }
    async notif_foodBankRolled(args) {
        this.dispatch({ type: 'foodBankRolled', size: args.size });
    }
    async notif_animalPlayed(args) {
        this.dispatch({
            type: 'animalPlayed',
            playerId: Number(args.player_id),
            animalId: Number(args.animal_id),
            position: Number(args.position),
        });
    }
    async notif_traitPlayed(args) {
        this.dispatch({
            type: 'traitPlayed',
            playerId: Number(args.player_id),
            animalId: Number(args.animal_id),
            foodNeed: args.food_need,
            trait: { cardId: Number(args.card_id), cardType: args.card_type, traitId: args.trait_id, face: args.face, used: false, fat: false },
        });
    }
    async notif_pairTraitPlayed(args) {
        this.dispatch({
            type: 'pairTraitPlayed',
            playerId: Number(args.player_id),
            link: {
                cardId: Number(args.card_id),
                cardType: args.card_type,
                traitId: args.trait_id,
                face: args.face,
                animalA: Number(args.animal_a),
                animalB: Number(args.animal_b),
                directed: Boolean(args.directed),
            },
        });
    }
    async notif_foodShared(args) {
        this.dispatch({
            type: 'foodShared',
            animalId: Number(args.animal_id),
            red: Boolean(args.red),
            toFat: Boolean(args.to_fat),
            foodBank: Number(args.food_bank),
        });
    }
    async notif_foodDestroyed(args) {
        this.dispatch({ type: 'foodDestroyed', foodBank: Number(args.food_bank) });
    }
    async notif_tokenStolen(args) {
        this.dispatch({
            type: 'tokenStolen',
            pirateId: Number(args.pirate_id),
            cardId: Number(args.card_id),
            victimId: Number(args.victim_id),
            red: Boolean(args.red),
            outcome: String(args.outcome),
        });
    }
    async notif_animalHibernated(args) {
        this.dispatch({ type: 'animalHibernated', animalId: Number(args.animal_id), cardId: Number(args.card_id) });
    }
    async notif_foodTaken(args) {
        this.dispatch({ type: 'foodTaken', animalId: Number(args.animal_id), foodBank: args.food_bank, toFat: Boolean(args.to_fat) });
    }
    async notif_fatUsed(args) {
        this.dispatch({ type: 'fatUsed', animalId: Number(args.animal_id), count: Number(args.count) });
    }
    async notif_attackStarted(args) {
        this.dispatch({ type: 'attackStarted', attackerId: Number(args.attacker_id) });
    }
    async notif_defenseUsed(args) {
        this.dispatch({
            type: 'defenseUsed',
            animalId: Number(args.animal_id),
            ownerId: Number(args.player_id),
            cardId: Number(args.card_id),
            cardUsed: Boolean(args.card_used),
            droppedCardId: Number(args.dropped_card_id),
            foodNeed: Number(args.food_need),
            attackerId: Number(args.attacker_id),
            blueGained: Number(args.blue_gained),
            fatGained: Number(args.fat_gained),
        });
    }
    async notif_animalEaten(args) {
        this.dispatch({
            type: 'animalEaten',
            attackerId: Number(args.attacker_id),
            victimId: Number(args.victim_id),
            victimOwnerId: Number(args.victim_owner_id),
            blueGained: args.blue_gained,
            fatGained: args.fat_gained ?? 0,
        });
    }
    async notif_attackerPoisoned(args) {
        this.dispatch({ type: 'attackerPoisoned', animalId: Number(args.animal_id) });
    }
    async notif_scavengerFed(args) {
        this.dispatch({ type: 'scavengerFed', animalId: Number(args.animal_id), toFat: Boolean(args.to_fat) });
    }
    async notif_animalDied(args) {
        this.dispatch({ type: 'animalDied', ownerId: Number(args.player_id), animalId: Number(args.animal_id) });
    }
    async notif_cardsDealt(args) {
        this.dispatch({
            type: 'cardsDealt',
            playerId: Number(args.player_id),
            handCount: args.hand_count,
            deckCount: args.deck_count,
            cards: args._private?.cards ?? [],
        });
    }
    async notif_lastTurnStarted(_args) {
        this.dispatch({ type: 'lastTurnStarted' });
    }
    ///////////////////////////////////////////////////
    dispatch(event) {
        this.board = applyEvent(this.board, event);
        this.render();
    }
    render() {
        this.view.render({ board: this.board, seats: this.seats, meId: this.meId, selection: this.selection });
        this.panels.render(this.board);
    }
}

export { Game };
