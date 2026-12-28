// @see docs/spec/05-architecture.md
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
        attack: null,
    };
}
function isFed(animal) {
    return animal.fedByTrait || animal.red + animal.blue >= animal.foodNeed;
}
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
function linksOf(state, animalId) {
    return state.links.filter((l) => l.animalA === animalId || l.animalB === animalId);
}
function removeAnimal(state, animalId, ownerId) {
    const animal = findAnimal(state, animalId);
    const links = linksOf(state, animalId);
    const cards = (animal ? 1 + animal.traits.length : 1) + links.length;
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
            return {
                ...state,
                turnNo: event.turnNo,
                firstPlayerId: event.firstPlayerId,
                foodBank: 0,
                passed: [],
                attack: null,
                poisoned: [],
                animals: state.animals.map((a) => ({
                    ...a,
                    red: 0,
                    blue: 0,
                    fedByTrait: false,
                    traits: a.traits.map((t) => ({ ...t, used: false, resting: event.restingCardIds.includes(t.cardId) })),
                })),
            };
        case 'playerPassed':
            return state.passed.includes(event.playerId)
                ? state
                : { ...state, passed: [...state.passed, event.playerId] };
        case 'foodBankRolled':
            return { ...state, foodBank: event.size, passed: [] };
        case 'animalPlayed': {
            const added = {
                id: event.animalId, ownerId: event.playerId, position: event.position, red: 0, blue: 0, foodNeed: 1, fedByTrait: false, traits: [],
            };
            return { ...leaveHand(state, event.playerId, event.animalId), animals: [...state.animals, added] };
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
            return {
                ...updateAnimal(state, event.animalId, (a) => useCard(a, event.cardId)),
                foodBank: event.foodBank,
            };
        case 'traitsRecovered':
            return {
                ...state,
                animals: state.animals.map((a) => ({
                    ...a,
                    traits: a.traits.map((t) => (event.cardIds.includes(t.cardId) ? { ...t, used: false } : t)),
                })),
            };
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
            return updateAnimal({ ...state, attack: { attackerId: event.attackerId, targetId: event.targetId } }, event.attackerId, (a) => ({
                ...a,
                traits: a.traits.map((t) => (t.traitId === 'carnivorous' ? { ...t, used: true } : t)),
            }));
        case 'attackShown':
            return { ...state, attack: { attackerId: event.attackerId, targetId: event.targetId } };
        case 'defenseUsed': {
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
            // The arrow: a redirect aims it at the new target. An escape or a dropped trait ends the attack.
            // A failed defense leaves it (the attack goes on).
            const attack = event.result === 'redirected'
                ? { attackerId: event.attackerId, targetId: event.newTargetId }
                : event.result === 'escaped' || event.result === 'trait_dropped' ? null : withDiscard.attack;
            return updateAnimal({ ...withDiscard, attack }, event.attackerId, (a) => storeFat({ ...a, blue: a.blue + event.blueGained }, event.fatGained));
        }
        case 'animalEaten':
            return updateAnimal(removeAnimal({ ...state, attack: null }, event.victimId, event.victimOwnerId), event.attackerId, (a) => storeFat({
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
        case 'animalsDied':
            return event.animals.reduce((board, a) => removeAnimal(board, a.animalId, a.ownerId), state);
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

class AttackResponse {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
        this.active = false;
        this.options = { attackerId: 0, targetId: 0, defenses: [] };
        this.picking = null;
    }
    onEnteringState(args, isCurrentPlayerActive) {
        this.active = isCurrentPlayerActive;
        this.options = {
            attackerId: Number(args.attackerId),
            targetId: Number(args.targetId),
            defenses: (args.defenses ?? []).map((d) => ({ ...d, cardId: Number(d.cardId), choices: d.choices.map(Number) })),
        };
        this.game.showAttack(this.options.attackerId, this.options.targetId);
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
        this.game.setInput({ cards: false, selectedCardId: null, animals: marks, selectedAnimalId: this.options.targetId, traits }, {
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

class Development {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
        this.active = false;
        this.mustPlay = false;
        this.targets = {};
        this.pairTargets = {};
        this.pairFirst = null;
        this.selectedCardId = null;
        this.placingFace = null;
    }
    onEnteringState(args, isCurrentPlayerActive) {
        this.active = isCurrentPlayerActive;
        this.mustPlay = Boolean(args.mustPlay);
        this.targets = args._private?.traitTargets ?? {};
        this.pairTargets = args._private?.pairTargets ?? {};
        this.pairFirst = null;
        this.selectedCardId = null;
        this.placingFace = null;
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
        this.show();
    }
    playAsAnimal(cardId) {
        this.game.send('actPlayAnimal', { cardId }, () => this.show());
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
        if (cardId !== null && this.placingFace !== null && this.isPair(cardId, this.placingFace)) {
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
            // @see docs/spec/open-questions.md item 38
            this.bga.statusBar.setTitle(_('You have no animals: choose a card to play'));
        }
        else {
            this.bga.statusBar.addActionButton(_('Pass'), () => this.game.send('actPass', {}, () => this.show()), {
                color: 'alert',
                confirm: this.game.hand().length > 0 ? _('Pass and play no more cards this turn?') : undefined,
            });
        }
        const choosing = this.placingFace !== null;
        this.game.setInput({ cards: !choosing, selectedCardId: cardId, animals: marks, selectedAnimalId: this.pairFirst }, {
            onCardClick: (id) => this.onCardClick(id),
            onAnimalClick: (id) => this.onAnimalClick(id),
        });
    }
}

class Feeding {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
        this.active = false;
        this.options = { animalIds: [], attacks: {}, fat: {}, turnClosed: false, canEndTurn: false, grazing: [], piracy: {}, hibernation: [] };
        this.picked = null;
        this.mode = 'idle';
    }
    onEnteringState(args, isCurrentPlayerActive) {
        this.active = isCurrentPlayerActive;
        this.options = {
            animalIds: (args.animalIds ?? []).map(Number),
            attacks: args.attacks ?? {},
            fat: args.fat ?? {},
            turnClosed: Boolean(args.turnClosed),
            canEndTurn: Boolean(args.canEndTurn),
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
                run: () => this.game.send('actGraze', { animalId }, () => this.reset()),
            });
        }
        if (this.piracyVictims(animalId).length > 0) {
            out.push({
                label: _('Use Piracy'),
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
        // Never run on a bare tap: a missed tap must not cost the player a move. The animal's buttons come first.
        if (choices.length > 0) {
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
            this.bga.statusBar.setTitle(_('${you} must choose an action for this animal'));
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
            const closing = this.options.animalIds.length > 0
                || Object.keys(this.options.fat).length > 0
                || Object.values(this.options.attacks).some((t) => t.length > 0);
            const title = this.options.turnClosed
                ? _('${you} may use Grazing (tap an animal) or end your turn')
                : this.options.canEndTurn
                    ? _('${you} may use a trait (tap an animal) or skip the round')
                    : closing
                        ? _('${you} must feed an animal or attack (tap an animal)')
                        : _('${you} may use a trait (tap an animal)');
            this.bga.statusBar.setTitle(title);
            if (this.options.canEndTurn) {
                this.bga.statusBar.addActionButton(this.options.turnClosed ? _('End turn') : _('Skip round'), () => this.game.send('actEndTurn', {}, () => this.reset()), { color: this.options.turnClosed ? 'alert' : 'secondary' });
            }
        }
        this.game.setInput({ cards: false, selectedCardId: null, animals: marks, selectedAnimalId: picked }, { onAnimalClick: (id) => this.onAnimalClick(id) });
    }
}

// The owner picks which pairwise link passes the food on next.
// A link with a clear direction: click its strip. A link that can go both ways: click the animal that
// gets the food. When that animal could get it from more than one link, click the strip first.
// @see docs/spec/open-questions.md item 48, docs/spec/11-frontend.md
class ShareFood {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
        this.active = false;
        this.moves = [];
        this.pickedLink = null;
    }
    onEnteringState(args, isCurrentPlayerActive) {
        this.active = isCurrentPlayerActive;
        this.moves = (args.moves ?? []).map((m) => ({
            linkId: Number(m.linkId),
            traitId: m.traitId,
            fromAnimalId: Number(m.fromAnimalId),
            toAnimalId: Number(m.toAnimalId),
        }));
        this.pickedLink = null;
        this.show();
    }
    onLeavingState() {
        this.active = false;
        this.pickedLink = null;
        this.game.clearInput();
    }
    show() {
        if (!this.active) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        const marks = {};
        if (this.pickedLink !== null) {
            this.bga.statusBar.setTitle(_('${you} must choose which animal gets the food'));
            this.movesOf(this.pickedLink).forEach((m) => { marks[m.toAnimalId] = 'feed'; });
            this.bga.statusBar.addActionButton(_('Cancel'), () => {
                this.pickedLink = null;
                this.show();
            }, { color: 'secondary' });
        }
        else {
            this.bga.statusBar.setTitle(_('${you} must choose which pairwise trait to use'));
            this.directAnimals().forEach((id) => { marks[id] = 'feed'; });
        }
        const links = this.pickedLink === null ? [...new Set(this.moves.map((m) => m.linkId))] : [this.pickedLink];
        this.game.setInput({ cards: false, selectedCardId: null, animals: marks, selectedAnimalId: null, traits: links }, {
            onTraitClick: (linkId) => this.onLink(linkId),
            onAnimalClick: (animalId) => this.onAnimal(animalId),
        });
    }
    onLink(linkId) {
        const moves = this.movesOf(linkId);
        if (moves.length === 1) {
            this.send(moves[0]);
        }
        else if (moves.length > 1) {
            this.pickedLink = linkId;
            this.show();
        }
    }
    onAnimal(animalId) {
        if (this.pickedLink !== null) {
            const move = this.movesOf(this.pickedLink).find((m) => m.toAnimalId === animalId);
            if (move !== undefined) {
                this.send(move);
            }
            return;
        }
        if (this.directAnimals().includes(animalId)) {
            this.send(this.moves.find((m) => m.toAnimalId === animalId));
        }
    }
    // Animals the owner may click at once: only one move feeds them, and that move's link goes both ways.
    directAnimals() {
        const out = [];
        for (const m of this.moves) {
            const feedsIt = this.moves.filter((x) => x.toAnimalId === m.toAnimalId);
            if (feedsIt.length === 1 && this.movesOf(m.linkId).length > 1) {
                out.push(m.toAnimalId);
            }
        }
        return out;
    }
    movesOf(linkId) {
        return this.moves.filter((m) => m.linkId === linkId);
    }
    send(move) {
        this.pickedLink = null;
        this.game.send('actShareFood', { linkId: move.linkId, animalId: move.toAnimalId }, () => this.show());
    }
}

// @see docs/spec/08-localization.md
class CardArt {
    constructor(imgRoot, locale = 'en') {
        this.imgRoot = imgRoot;
        this.locale = locale;
    }
    front(cardType) {
        return cardType === 'blank' ? null : `${this.imgRoot}cards/${this.locale}/${cardType}.png`;
    }
    token(kind) {
        return `${this.imgRoot}tokens/${kind}.svg`;
    }
    // The two animals on the Symbiosis card. Both files are 128 x 128, so they show at the same size.
    symbiosisRole(role) {
        return `${this.imgRoot}symbiosis/${role === 'symbiont' ? 'crocodile' : 'bird'}.png`;
    }
    back() {
        return `${this.imgRoot}cards/card_back.png`;
    }
}

// All animation lengths in one place. Change a number, then run `npm run build:ts`.
// Times are in milliseconds. Raise a number to make that animation slower.
// @see docs/spec/11-frontend.md ("Animations")
// Multiplies every time below. 1 = as written. 0.5 = twice as fast. 2 = twice as slow.
const SPEED_FACTOR = 1;
const t = (ms) => Math.round(ms * SPEED_FACTOR);
const ANIMATION_MS = {
    // Dice (food bank roll, Running): appear, stay, vanish.
    diceAppear: t(500),
    diceHold: t(2000),
    diceVanish: t(500),
    // A played card flies from the hand (or a hand pile) to where it lands.
    cardFlight: t(1100),
    // A food token flies to an animal.
    tokenFlight: t(900),
    // Grazing: a red token flies from the middle to the Grazing card and fades out there.
    grazingFlight: t(1000),
    // A token of a new food bank pops in. Each token waits `bankPopStep` after the one before,
    // but the whole row never takes longer than `bankPopTotal`.
    bankPop: t(440),
    bankPopStep: t(120),
    bankPopTotal: t(1000),
    // A dying animal: each card flies to the discard pile. The next card starts `deathStagger` later.
    deathFlight: t(1000),
    deathStagger: t(140),
    // But all the cards of one player (an extinction) never start more than this far apart.
    deathStaggerTotal: t(2000),
    // The animals that stay slide together to close the gap.
    rowSlide: t(600),
    // The attack arrow: it grows from the attacker to the target, stays at least `attackHold`
    // (counted from when it is fully drawn) before the next step of the attack is shown, swings to a new
    // target (Mimicry), and fades when the attack is over.
    attackDraw: t(800),
    attackHold: t(1200),
    attackRetarget: t(600),
    attackFade: t(400),
    // Dealing: every player's cards leave the deck at the same time. Inside one player's deal,
    // the next card starts `dealGap` after the one before.
    dealFlight: t(1000),
    dealGap: t(200),
};

// Easings from https://easings.net, as CSS values. Bounce and elastic have no cubic-bezier, so they are not here.
// The overshoot ones (Back) go past the end: do not use them for a cut (clip-path).
// @see docs/spec/11-frontend.md ("Animations")
const EASINGS = {
    linear: 'linear',
    easeInSine: 'cubic-bezier(0.12, 0, 0.39, 0)',
    easeOutSine: 'cubic-bezier(0.61, 1, 0.88, 1)',
    easeInOutSine: 'cubic-bezier(0.37, 0, 0.63, 1)',
    easeInCubic: 'cubic-bezier(0.32, 0, 0.67, 0)',
    easeOutCubic: 'cubic-bezier(0.33, 1, 0.68, 1)',
    easeInOutCubic: 'cubic-bezier(0.65, 0, 0.35, 1)',
    easeInQuint: 'cubic-bezier(0.64, 0, 0.78, 0)',
    easeOutQuint: 'cubic-bezier(0.22, 1, 0.36, 1)',
    easeInOutQuint: 'cubic-bezier(0.83, 0, 0.17, 1)',
    easeOutExpo: 'cubic-bezier(0.16, 1, 0.3, 1)',
    easeInOutExpo: 'cubic-bezier(0.87, 0, 0.13, 1)',
    easeOutBack: 'cubic-bezier(0.34, 1.56, 0.64, 1)',
    easeInOutBack: 'cubic-bezier(0.68, -0.6, 0.32, 1.6)',
};
// The easing of each animation, in one place. Change a name, then run `npm run build:ts`.
// The names of the animations are the same as in ANIMATION_MS (AnimationTimings.ts).
const EASING = {
    diceAppear: EASINGS.easeInOutCubic,
    diceVanish: EASINGS.easeInOutCubic,
    cardFlight: EASINGS.easeInOutCubic,
    tokenFlight: EASINGS.easeInOutCubic,
    grazingFlight: EASINGS.easeInOutCubic,
    bankPop: EASINGS.easeInOutCubic,
    deathFlight: EASINGS.easeInOutCubic,
    rowSlide: EASINGS.easeInOutCubic,
    attackDraw: EASINGS.easeInOutCubic,
    attackRetarget: EASINGS.easeInOutCubic,
    dealFlight: EASINGS.easeInOutCubic,
};

// A card that flies. It has two faces, so it can turn over on the way.
// @see docs/spec/11-frontend.md ("Animations")
function buildGhost(look, width, height) {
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
    }
    else {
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
function turnAngles(look) {
    const from = look.startFace === 'front' ? 0 : 180;
    return [from, look.flip ? from + 180 : from];
}
// Cut the bottom of the card, from `fromHeight` to `toHeight` (pixels of the full card height). The cut is on the
// two faces, so it turns with the card. A cut on the outer box would stay still while the card turns in 3D, and it
// would clip the parts that come closer to the viewer. `hold` (0 to 1) is the share of the flight before the cut moves.
// Only one edge cuts (the bottom, or the top when `fromTop`). The other three edges are pushed far out (-100%), so the
// turning card is not masked by a square.
// A card that starts full (no cut) keeps its bottom edge out too, until the cut is needed.
function cutAnimations(ghost, fullHeight, fromHeight, toHeight, timing, hold = 0, fromTop = false) {
    // `fromTop`: the card ends turned 180 degrees, so the strip that stays is the bottom of the picture.
    const clip = (edge) => (fromTop ? `inset(${edge} -100% -100% -100%)` : `inset(-100% -100% ${edge} -100%)`);
    const cut = (h) => `${Math.max(fullHeight - h, 0)}px`;
    const frames = fromHeight >= fullHeight
        ? [
            { clipPath: clip('-100%'), offset: 0 },
            { clipPath: clip('0px'), offset: Math.max(hold, 0.2) },
            { clipPath: clip(cut(toHeight)), offset: 1 },
        ]
        : [
            { clipPath: clip(cut(fromHeight)), offset: 0 },
            { clipPath: clip(cut(toHeight)), offset: 1 },
        ];
    return Array.from(ghost.inner.children).map((face) => face.animate(frames, timing));
}

// Photo of the table's card shape (art is 726 x 1063 px).
const CARD_RATIO$2 = 1063 / 726;
const HIDDEN$3 = 'evo-flight-hidden';
const NO_FLIGHT$2 = { run: () => Promise.resolve() };
// A played card flies from my hand card, or from the other player's hand pile, to where it lands.
// Use: `prepare` before the scene changes, then change the scene, then `await run()`.
// @see docs/spec/11-frontend.md ("Animations")
class CardFlights {
    constructor(root, art, motion, meId) {
        this.root = root;
        this.art = art;
        this.motion = motion;
        this.meId = meId;
    }
    prepare(card) {
        if (!this.motion.enabled()) {
            return NO_FLIGHT$2;
        }
        const source = this.source(card);
        if (source === null) {
            return NO_FLIGHT$2;
        }
        // The animal and its trait cards move when the trait is added (the animal gets taller). Their old places are
        // read now, before the scene changes, so the copies in the flight layer can slide like the originals.
        const before = card.kind === 'trait' ? this.placesOfStacks() : new Map();
        return { run: () => this.fly(card, source, before) };
    }
    placesOfStacks() {
        const places = new Map();
        this.root.querySelectorAll('.evo-animal[data-animal-id], .evo-trait[data-trait-card-id]').forEach((el) => {
            places.set(CardFlights.keyOf(el), el.getBoundingClientRect());
        });
        return places;
    }
    static keyOf(el) {
        return el.dataset.animalId !== undefined ? `animal:${el.dataset.animalId}` : `trait:${el.dataset.traitCardId}`;
    }
    // Where the card starts, read before the scene changes (my hand card is removed by the change).
    source(card) {
        if (card.playerId === this.meId) {
            const el = this.root.querySelector(`.evo-card[data-card-id="${card.cardId}"]`);
            return el === null ? null : { rect: el.getBoundingClientRect(), type: el.dataset.zoomType ?? null, mine: true };
        }
        const pile = this.root.querySelector(`[data-player-id="${card.playerId}"] .evo-pile-hand .evo-pile-stack`);
        return pile === null ? null : { rect: pile.getBoundingClientRect(), type: card.cardType ?? null, mine: false };
    }
    // Keyframes of the ghost box: move, rotate and scale together, from the start to the end, around the center of the card.
    // The animal ends on its side (turned 90 degrees left, as wide as an upright card). A bottom trait ends turned 180
    // degrees, so its bottom trait is at the top. Other cards do not turn.
    path(card, from, to, width, height, scale) {
        const onSide = card.kind === 'animal';
        // The animal box is its own end shape. A trait or pairwise box is a strip of the full card: the full card
        // lies at the top of that box, and the cut hides the rest.
        const toCenterY = onSide ? to.top + to.height / 2 : to.top + height / 2;
        const [fx, fy] = [from.left + from.width / 2 - width / 2, from.top + from.height / 2 - height / 2];
        const [tx, ty] = [to.left + width / 2 - width / 2, toCenterY - height / 2];
        const angle = onSide ? -90 : (card.face === 'bottom' ? 180 : 0);
        const endScale = onSide ? width / height : 1;
        return [
            { transformOrigin: '50% 50%', transform: `translate(${fx}px, ${fy}px) rotate(0deg) scale(${scale})` },
            { transformOrigin: '50% 50%', transform: `translate(${tx}px, ${ty}px) rotate(${angle}deg) scale(${endScale})` },
        ];
    }
    target(card) {
        const selector = card.kind === 'animal'
            ? `.evo-animal[data-animal-id="${card.cardId}"]`
            : `[data-trait-card-id="${card.cardId}"]`;
        return this.root.querySelector(selector);
    }
    look(card, type, mine) {
        const back = this.art.back();
        const front = type === null ? null : this.art.front(type);
        if (card.kind === 'animal') {
            // The animal lies back side up. My card turns over on the way. A hidden card is a back already.
            return { frontUrl: front, backUrl: back, startFace: mine ? 'front' : 'back', flip: mine, bottom: false };
        }
        // A trait lies front side up. A hidden card turns over on the way.
        return { frontUrl: front, backUrl: back, startFace: mine ? 'front' : 'back', flip: !mine, bottom: card.face === 'bottom' };
    }
    async fly(card, source, before) {
        const target = this.target(card);
        if (target === null) {
            return;
        }
        const to = target.getBoundingClientRect();
        const width = to.width;
        const height = width * CARD_RATIO$2;
        const ghost = buildGhost(this.look(card, source.type, source.mine), width, height);
        const [from, until] = turnAngles(this.look(card, source.type, source.mine));
        const scale = source.rect.width / width;
        target.classList.add(HIDDEN$3);
        this.motion.layer().appendChild(ghost.el);
        const timing = { duration: ANIMATION_MS.cardFlight, easing: EASING.cardFlight, fill: 'forwards' };
        const animations = [
            ghost.el.animate(this.path(card, source.rect, to, width, height, scale), timing),
            ghost.inner.animate([
                { transform: `rotateY(${from}deg)` },
                { transform: `rotateY(${until}deg)` },
            ], timing),
        ];
        // A pairwise card is a strip in its lane. A trait ends as a strip under a shorter animal card (cut in the last
        // 40%). The card is turned 180 degrees at the end when it is a bottom trait, so the strip is the bottom of the
        // card picture: the cut comes from the top edge then.
        const turned = card.face === 'bottom';
        if (card.kind === 'link') {
            animations.push(...cutAnimations(ghost, height, height, to.height, timing, 0, turned));
        }
        if (card.kind === 'trait') {
            animations.push(...cutAnimations(ghost, height, height, to.height, timing, 0.6, turned));
        }
        // A trait card flies as a whole card and lands under the animal (and under its older trait cards).
        // The originals under the copies are hidden too. Their seat may slide (the first trait makes the animal
        // move a little), and a moving original next to a standing copy looks like a second animal card.
        const covered = card.kind === 'trait' ? this.coveredOf(target) : [];
        const covers = covered.map((el) => this.copyOf(el));
        // The copies show the animal and its older traits. They slide from the old place to the new one, as the hidden
        // originals do, so the animal does not jump when the trait makes it move.
        covered.forEach((el, i) => {
            const old = before.get(CardFlights.keyOf(el));
            const now = el.getBoundingClientRect();
            if (old !== undefined && (Math.abs(old.left - now.left) >= 0.5 || Math.abs(old.top - now.top) >= 0.5)) {
                animations.push(covers[i].animate([{ transform: `translate(${old.left - now.left}px, ${old.top - now.top}px)` }, { transform: 'translate(0px, 0px)' }], { duration: ANIMATION_MS.rowSlide, easing: EASING.rowSlide, fill: 'backwards' }));
            }
        });
        covered.forEach((el) => el.classList.add(HIDDEN$3));
        covers.forEach((el) => this.motion.layer().appendChild(el));
        try {
            await Promise.all(animations.map((a) => a.finished));
        }
        finally {
            target.classList.remove(HIDDEN$3);
            covered.forEach((el) => el.classList.remove(HIDDEN$3));
            ghost.el.remove();
            covers.forEach((el) => el.remove());
        }
    }
    // The flying card lies in a layer above the whole page, but a trait card must go UNDER its animal. So the
    // cards that will lie above it (the animal and the older trait cards of the animal) are copied into the
    // layer, on top of the flying card, exactly over the originals. The copies look the same as the originals,
    // so the player sees the card slide in under them. They are removed when the flight ends.
    coveredOf(target) {
        const stack = target.closest('.evo-animal-stack');
        if (stack === null) {
            return [];
        }
        const zOf = (el) => Number(getComputedStyle(el).zIndex) || 0;
        return [...stack.querySelectorAll('.evo-trait, .evo-animal')]
            .filter((el) => el !== target && zOf(el) > zOf(target));
    }
    copyOf(el) {
        const rect = el.getBoundingClientRect();
        const copy = el.cloneNode(true);
        copy.classList.remove(HIDDEN$3);
        copy.style.position = 'absolute';
        copy.style.margin = '0';
        copy.style.transform = 'none';
        copy.style.left = `${rect.left}px`;
        copy.style.top = `${rect.top}px`;
        copy.style.width = `${rect.width}px`;
        copy.style.height = `${rect.height}px`;
        copy.style.zIndex = String(Number(getComputedStyle(el).zIndex) || 0);
        copy.style.pointerEvents = 'none';
        return copy;
    }
}

const CARD_RATIO$1 = 1063 / 726;
const HIDDEN$2 = 'evo-flight-hidden';
// Dealing is one action: the cards of every player leave the deck at the same time. My cards fly to
// my hand and turn face up. The cards of the other players fly face down to their hand piles.
// The deck number and the hand pile numbers change as the cards land.
// Use: `prepare` before the scene changes, change the scene, then `start` (it does not wait).
// Other notifications wait for `settled()`, so the screen never runs ahead of the flights.
// @see docs/spec/12-implementation-plan.md (slice 15)
class DealFlights {
    constructor(root, art, motion, meId) {
        this.root = root;
        this.art = art;
        this.motion = motion;
        this.meId = meId;
        this.pending = new Set();
        this.running = 0;
        this.deckShown = 0;
        this.deckFinal = 0;
    }
    prepare(playerId) {
        if (!this.motion.enabled()) {
            return null;
        }
        const deck = this.deckStack();
        if (deck === null) {
            return null;
        }
        if (this.running === 0) {
            this.deckShown = Number(this.deckCount()?.textContent) || 0;
        }
        return {
            playerId,
            deck: deck.getBoundingClientRect(),
            handBefore: new Set(this.handCards()),
            pileBefore: Number(this.pileCount(playerId)?.textContent) || 0,
        };
    }
    // Starts the flights and returns at once. `finalDeck` and `finalHand` are the counts after the deal.
    start(deal, finalDeck, finalHand) {
        if (deal === null) {
            return;
        }
        this.running += 1;
        this.deckFinal = finalDeck;
        const run = this.fly(deal, finalHand).finally(() => {
            this.running -= 1;
            this.pending.delete(run);
            if (this.running === 0) {
                this.writeDeck(this.deckFinal);
            }
        });
        this.pending.add(run);
    }
    // Resolves when every deal flight is over.
    async settled() {
        while (this.pending.size > 0) {
            await Promise.all([...this.pending]);
        }
    }
    async fly(deal, finalHand) {
        const mine = deal.playerId === this.meId;
        const targets = mine
            ? this.handCards().filter((el) => !deal.handBefore.has(el))
            : this.pileCards(deal.playerId, finalHand - deal.pileBefore);
        // The scene already shows the final numbers. Show the old numbers again, count up as cards land.
        this.writeDeck(this.deckShown);
        const pileCount = this.pileCount(deal.playerId);
        if (!mine && pileCount !== null) {
            pileCount.textContent = String(deal.pileBefore);
        }
        if (mine) {
            targets.forEach((el) => el.classList.add(HIDDEN$2));
        }
        let landed = 0;
        try {
            await Promise.all(targets.map(async (target, i) => {
                await this.motion.wait(i * ANIMATION_MS.dealGap);
                await this.flyOne(deal, target, mine);
                landed += 1;
                target.classList.remove(HIDDEN$2);
                this.deckShown = Math.max(this.deckFinal, this.deckShown - 1);
                this.writeDeck(this.deckShown);
                if (!mine && pileCount !== null) {
                    pileCount.textContent = String(Math.min(finalHand, deal.pileBefore + landed));
                }
            }));
        }
        finally {
            targets.forEach((el) => el.classList.remove(HIDDEN$2));
            if (!mine && pileCount !== null) {
                pileCount.textContent = String(finalHand);
            }
        }
    }
    // One target per new card: my new hand card, or (for another player) the hand pile once per card.
    pileCards(playerId, count) {
        const pile = this.root.querySelector(`[data-player-id="${playerId}"] .evo-pile-hand .evo-pile-stack`);
        return pile === null ? [] : Array.from({ length: Math.max(0, count) }, () => pile);
    }
    async flyOne(deal, target, mine) {
        const to = target.getBoundingClientRect();
        const width = to.width;
        const height = mine ? width * CARD_RATIO$1 : to.height;
        const type = mine ? target.dataset.zoomType ?? null : null;
        const look = {
            frontUrl: type === null ? null : this.art.front(type),
            backUrl: this.art.back(),
            startFace: 'back',
            // My card turns over on the way, so its face is up in my hand.
            flip: mine,
            bottom: false,
        };
        const ghost = buildGhost(look, width, height);
        const [from, until] = turnAngles(look);
        const scale = deal.deck.width / width;
        const timing = { duration: ANIMATION_MS.dealFlight, easing: EASING.dealFlight, fill: 'forwards' };
        this.motion.layer().appendChild(ghost.el);
        try {
            await Promise.all([
                ghost.el.animate([
                    { transform: `translate(${deal.deck.left}px, ${deal.deck.top}px) scale(${scale})` },
                    { transform: `translate(${to.left}px, ${to.top}px) scale(1)` },
                ], timing).finished,
                ghost.inner.animate([{ transform: `rotateY(${from}deg)` }, { transform: `rotateY(${until}deg)` }], timing).finished,
            ]);
        }
        finally {
            ghost.el.remove();
        }
    }
    writeDeck(value) {
        const count = this.deckCount();
        if (count !== null) {
            count.textContent = String(value);
        }
    }
    deckStack() {
        return this.root.querySelector('.evo-pile-deck .evo-pile-stack');
    }
    deckCount() {
        return this.root.querySelector('.evo-pile-deck .evo-pile-count');
    }
    pileCount(playerId) {
        return this.root.querySelector(`[data-player-id="${playerId}"] .evo-pile-hand .evo-pile-count`);
    }
    handCards() {
        return [...this.root.querySelectorAll('.evo-hand .evo-card')];
    }
}

// Distances and cuts of the cards under and around the animals. Change a number, then run `npm run build:ts`.
// They are given to the stylesheet as CSS variables (`applyTableLayout`), and used by the line drawing.
// @see docs/spec/11-frontend.md ("Table details")
const TABLE_LAYOUT = {
    // Size of all table cards on a desktop screen, as a multiple of the base width (168 px).
    // 0.85 fits 3 players (3 animals, 4 traits, 2 pairwise rows each) on 1920 x 1080 without a scroll.
    cardScale: 0.85,
    // A trait card lies under its animal. This much of it shows from the top, as a share of the card height
    // (0.2 = the top fifth, the part with the trait name). It is also how far each trait card is shifted up.
    traitVisibleShare: 0.18,
    // Space in pixels between the shown strips of two trait cards.
    traitGap: 0,
    // A pairwise card is cut to a strip in a row under the animals. This much of it shows from the top,
    // as a share of the card height.
    pairwiseVisibleShare: 0.18,
    // Space in pixels between the animals and the first row of pairwise cards.
    pairwiseGapToAnimals: 10,
    // Space in pixels between two rows of pairwise cards.
    pairwiseGapBetweenRows: 8,
    // Space in pixels between two strips side by side in one row.
    pairwiseGapBetweenStripsInLane: 4,
    // The crocodile and the bird on the two lines of a Symbiosis link (img/symbiosis).
    // Size: width and height as a multiple of the height of a pairwise strip. Both pictures get the same size.
    symbiosisIconSize: 0.85,
    // The pictures sit under the animals. A row with Symbiosis starts its lanes below them.
    // Free space in pixels above and below the picture.
    symbiosisIconGap: 6,
    // 1 is solid, 0 is invisible.
    symbiosisIconOpacity: 1,
};
// Sets the CSS variables the stylesheet reads. Call once, with the element that holds the table.
function applyTableLayout(el) {
    el.style.setProperty('--evo-card-scale', String(TABLE_LAYOUT.cardScale));
    el.style.setProperty('--evo-trait-share', String(TABLE_LAYOUT.traitVisibleShare));
    el.style.setProperty('--evo-trait-gap', `${TABLE_LAYOUT.traitGap}px`);
    el.style.setProperty('--evo-link-share', String(TABLE_LAYOUT.pairwiseVisibleShare));
    el.style.setProperty('--evo-link-gap-animals', `${TABLE_LAYOUT.pairwiseGapToAnimals}px`);
    el.style.setProperty('--evo-role-size', String(TABLE_LAYOUT.symbiosisIconSize));
    el.style.setProperty('--evo-role-opacity', String(TABLE_LAYOUT.symbiosisIconOpacity));
}

const CARD_RATIO = 1063 / 726;
const HIDDEN$1 = 'evo-flight-hidden';
const NO_FLIGHT$1 = { run: () => Promise.resolve() };
// Dying animals (one, or a whole extinction at once): their cards turn back side up and fly to the
// owners' discard piles, the count on each pile grows card by card, and the animals that stay slide
// together to close the gaps.
// Use: `prepare` before the scene changes, then change the scene, then `await run()`.
// @see docs/spec/11-frontend.md ("Animations")
class DeathFlights {
    constructor(root, art, motion) {
        this.root = root;
        this.art = art;
        this.motion = motion;
    }
    prepare(deaths) {
        if (!this.motion.enabled()) {
            return NO_FLIGHT$1;
        }
        const groups = new Map();
        const rows = new Set();
        const seenLinks = new Set();
        for (const death of deaths) {
            const card = this.root.querySelector(`.evo-animal[data-animal-id="${death.animalId}"]`);
            const stack = card?.closest('.evo-animal-stack') ?? null;
            const pile = this.pile(death.ownerId);
            if (card === null || stack === null || pile === null) {
                continue;
            }
            const group = groups.get(death.ownerId) ?? { leavers: [], countBefore: Number(pile.count.textContent) || 0 };
            stack.querySelectorAll('.evo-trait').forEach((el) => group.leavers.push(this.leaver(el)));
            for (const id of death.linkCardIds) {
                // A pairwise card between two dying animals leaves once.
                if (seenLinks.has(id)) {
                    continue;
                }
                seenLinks.add(id);
                const el = this.root.querySelector(`[data-link-card-id="${id}"]`);
                if (el !== null) {
                    group.leavers.push(this.leaver(el));
                }
            }
            const cardRect = card.getBoundingClientRect();
            group.leavers.push({ rect: cardRect, visibleHeight: cardRect.height, type: null, face: 'top', strip: false, onSide: true });
            groups.set(death.ownerId, group);
            const rowInner = stack.closest('.evo-row-inner');
            if (rowInner !== null) {
                rows.add(rowInner);
            }
        }
        if (groups.size === 0) {
            return NO_FLIGHT$1;
        }
        return { run: () => this.fly(groups, rows) };
    }
    // One trait card of a living animal goes to the discard pile (Tail Loss). The trait cards of the animal
    // that stay slide to their new places.
    prepareDrop(ownerId, cardId) {
        if (!this.motion.enabled()) {
            return NO_FLIGHT$1;
        }
        const el = this.root.querySelector(`.evo-trait:not(.evo-link-strip)[data-trait-card-id="${cardId}"]`);
        const stack = el?.closest('.evo-animal-stack') ?? null;
        const pile = this.pile(ownerId);
        if (el === null || stack === null || pile === null) {
            return NO_FLIGHT$1;
        }
        const group = { leavers: [this.leaver(el)], countBefore: Number(pile.count.textContent) || 0 };
        return { run: () => this.fly(new Map([[ownerId, group]]), new Set()) };
    }
    leaver(el) {
        const rect = el.getBoundingClientRect();
        // A trait is a whole card under the animal: only its top strip shows. A pairwise card is a strip itself.
        const visible = el.classList.contains('evo-link-strip') ? rect.height : rect.width * CARD_RATIO * TABLE_LAYOUT.traitVisibleShare;
        return {
            rect,
            visibleHeight: visible,
            type: el.dataset.zoomType ?? null,
            face: el.dataset.zoomFace === 'bottom' ? 'bottom' : 'top',
            strip: true,
        };
    }
    pile(ownerId) {
        const stack = this.root.querySelector(`[data-player-id="${ownerId}"] .evo-pile-discard .evo-pile-stack`);
        const count = stack?.querySelector('.evo-pile-count') ?? null;
        return stack === null || count === null ? null : { rect: stack.getBoundingClientRect(), count };
    }
    async fly(groups, rows) {
        // Link lines are measured for the final rows, so they stay hidden while the rows close up.
        const lines = [...rows].flatMap((row) => [...row.querySelectorAll('.evo-lanes, .evo-link-lines')]);
        lines.forEach((el) => el.classList.add(HIDDEN$1));
        // Read where the piles are NOW, before the slide starts. The group around a pile moved when the row
        // got narrower, and the slide moves it from its old place to this one. A pile read after the slide
        // started would be read at its old place (the start of the slide), and the cards would miss it.
        const piles = new Map();
        groups.forEach((_group, ownerId) => piles.set(ownerId, this.pile(ownerId)));
        const finals = new Map();
        const flights = [];
        groups.forEach((group, ownerId) => {
            const pile = piles.get(ownerId) ?? null;
            if (pile === null) {
                return;
            }
            // The scene already shows the final count. Show the old count again, then count up as cards land.
            const finalCount = pile.count.textContent ?? '';
            finals.set(pile.count, finalCount);
            pile.count.textContent = String(group.countBefore);
            const step = Math.min(ANIMATION_MS.deathStagger, ANIMATION_MS.deathStaggerTotal / group.leavers.length);
            let landed = 0;
            group.leavers.forEach((leaver, i) => {
                flights.push(this.flyOne(leaver, pile, i * step).then(() => {
                    landed += 1;
                    pile.count.textContent = String(Math.min(group.countBefore + landed, Number(finalCount) || group.countBefore + landed));
                }));
            });
        });
        try {
            await Promise.all(flights);
        }
        finally {
            finals.forEach((text, count) => {
                count.textContent = text;
            });
            lines.forEach((el) => el.classList.remove(HIDDEN$1));
        }
    }
    // The animal card starts on its side (turned 90 degrees left, as wide as an upright card) and turns upright.
    sideKeyframes(from, to, width, height, scale) {
        const center = (r) => [r.left + r.width / 2 - width / 2, r.top + r.height / 2 - height / 2];
        const [fx, fy] = center(from);
        const [tx, ty] = center(to);
        return [
            { transformOrigin: '50% 50%', transform: `translate(${fx}px, ${fy}px) rotate(-90deg) scale(${width / height})` },
            { transformOrigin: '50% 50%', transform: `translate(${tx}px, ${ty}px) rotate(0deg) scale(${scale})` },
        ];
    }
    async flyOne(leaver, pile, delay) {
        const width = leaver.rect.width;
        const height = width * CARD_RATIO;
        const look = {
            frontUrl: leaver.type === null ? null : this.art.front(leaver.type),
            backUrl: this.art.back(),
            // A strip shows its front. It turns over on the way. The animal is a back side already.
            startFace: leaver.strip ? 'front' : 'back',
            flip: leaver.strip,
            bottom: leaver.face === 'bottom',
        };
        const ghost = buildGhost(look, width, height);
        const startHeight = leaver.onSide === true ? height : leaver.visibleHeight;
        const [from, until] = turnAngles(look);
        const scale = pile.rect.width / width;
        const timing = { duration: ANIMATION_MS.deathFlight, delay, easing: EASING.deathFlight, fill: 'both' };
        this.motion.layer().appendChild(ghost.el);
        const animations = [
            ghost.el.animate(leaver.onSide === true ? this.sideKeyframes(leaver.rect, pile.rect, width, height, scale) : [
                { transform: `translate(${leaver.rect.left}px, ${leaver.rect.top}px) scale(1)` },
                { transform: `translate(${pile.rect.left}px, ${pile.rect.top}px) scale(${scale})` },
            ], timing),
            ghost.inner.animate([{ transform: `rotateY(${from}deg)` }, { transform: `rotateY(${until}deg)` }], timing),
        ];
        if (startHeight < height - 0.5) {
            // A strip, or the animal card (it lies on its side, shorter than an upright card): cut at the start.
            animations.push(...cutAnimations(ghost, height, startHeight, height, timing));
        }
        if (leaver.strip && leaver.face === 'bottom') {
            animations.push(ghost.art.animate([{ transform: 'rotate(180deg)' }, { transform: 'rotate(0deg)' }], timing));
        }
        try {
            await Promise.all(animations.map((a) => a.finished));
        }
        finally {
            ghost.el.remove();
        }
    }
}

// Pips of a die face on a 3 x 3 grid (cells 0 to 8, row by row).
const PIPS = {
    1: [4],
    2: [0, 8],
    3: [0, 4, 8],
    4: [0, 2, 6, 8],
    5: [0, 2, 4, 6, 8],
    6: [0, 2, 3, 5, 6, 8],
};
function dieElement(value) {
    const die = document.createElement('div');
    die.className = 'evo-die';
    die.setAttribute('role', 'img');
    die.setAttribute('aria-label', String(value));
    for (const cell of PIPS[value] ?? []) {
        const pip = document.createElement('span');
        pip.className = 'evo-pip';
        pip.style.gridArea = `${Math.floor(cell / 3) + 1} / ${(cell % 3) + 1}`;
        die.appendChild(pip);
    }
    return die;
}
// The dice of the food bank roll: they appear over the middle of the table, stay one second, and vanish.
// The values come from the server (foodBankRolled). The client never rolls.
// @see docs/spec/11-frontend.md ("Animations")
class DiceTray {
    constructor(motion, anchor) {
        this.motion = motion;
        this.anchor = anchor;
    }
    // `over` is the element the dice appear over (default: the middle of the table).
    // `outcome` gives the tray a green or red ring (Running: escaped or not).
    async show(dice, bonus, over, outcome) {
        if (!this.motion.enabled() || dice.length === 0) {
            return;
        }
        const tray = document.createElement('div');
        tray.className = 'evo-dice-tray';
        if (outcome !== undefined) {
            tray.classList.add(`evo-dice-${outcome}`);
        }
        dice.forEach((value) => tray.appendChild(dieElement(value)));
        if (bonus > 0) {
            const extra = document.createElement('span');
            extra.className = 'evo-dice-bonus';
            extra.textContent = `+${bonus}`;
            tray.appendChild(extra);
        }
        this.place(tray, over ?? this.anchor());
        this.motion.layer().appendChild(tray);
        const base = 'translate(-50%, -50%)';
        try {
            await tray.animate([
                { opacity: 0, transform: `${base} scale(0.5)` },
                { opacity: 1, transform: `${base} scale(1)` },
            ], { duration: ANIMATION_MS.diceAppear, easing: EASING.diceAppear, fill: 'forwards' }).finished;
            await this.motion.wait(ANIMATION_MS.diceHold);
            await tray.animate([
                { opacity: 1, transform: `${base} scale(1)` },
                { opacity: 0, transform: `${base} scale(0.5)` },
            ], { duration: ANIMATION_MS.diceVanish, easing: EASING.diceVanish, fill: 'forwards' }).finished;
        }
        finally {
            tray.remove();
        }
    }
    // Over the middle of the table, or over the middle of the screen when that is out of sight.
    place(tray, over) {
        const rect = over?.getBoundingClientRect();
        const inView = rect !== undefined
            && rect.bottom > 0 && rect.top < window.innerHeight && rect.right > 0 && rect.left < window.innerWidth;
        const x = inView && rect !== undefined ? rect.left + rect.width / 2 : window.innerWidth / 2;
        const y = inView && rect !== undefined ? rect.top + rect.height / 2 : window.innerHeight / 2;
        tray.style.left = `${x}px`;
        tray.style.top = `${y}px`;
    }
}

// Shared base for animations: one overlay layer above the page, and the switch that turns
// animations off. Animations only show what the server already decided, never a rule.
// @see docs/spec/11-frontend.md ("Animations")
class Motion {
    // `active` is BGA's "animations on" setting (gameui.bgaAnimationsActive).
    constructor(active) {
        this.active = active;
        this.layerEl = null;
    }
    // Off when the player turned animations off (also during replays), when the system asks for
    // reduced motion, or when the browser cannot animate.
    enabled() {
        if (!this.active() || typeof Element.prototype.animate !== 'function') {
            return false;
        }
        return !(typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }
    // A fixed layer over the page, so a flying card is never cut off by the scrolling field.
    layer() {
        if (this.layerEl === null) {
            this.layerEl = document.createElement('div');
            this.layerEl.className = 'evo-motion-layer';
            // Copies of table cards live in this layer, so it has the same sizes as the table.
            applyTableLayout(this.layerEl);
            document.body.appendChild(this.layerEl);
        }
        return this.layerEl;
    }
    wait(ms) {
        return new Promise((resolve) => window.setTimeout(resolve, ms));
    }
}

let reader = (el) => el.getBoundingClientRect();
function setLogicalRectReader(next) {
    reader = next;
}
function logicalRect(el) {
    return reader(el);
}

const HIDDEN = 'evo-flight-hidden';
const NO_FLIGHT = { run: () => Promise.resolve() };
function kindOf(token) {
    return token.classList.contains('evo-token-fat') ? 'fat' : token.classList.contains('evo-token-blue') ? 'blue' : 'red';
}
const ORDER = ['red', 'blue', 'fat'];
// Food tokens that move. A token that is new on an animal (red, blue, or fat on a Fat Tissue) flies
// from its source. Several new tokens fly one at a time, in order.
// Use: `prepare` before the scene changes, then change the scene, then `await run()`.
// @see docs/spec/11-frontend.md ("Animations")
class TokenFlights {
    constructor(root, art, motion) {
        this.root = root;
        this.art = art;
        this.motion = motion;
    }
    // The red tokens of a new food bank appear one after the other in the middle.
    prepareFill() {
        if (!this.motion.enabled()) {
            return NO_FLIGHT;
        }
        const before = new Set(this.bankTokens());
        return {
            run: async () => {
                const added = this.bankTokens().filter((t) => !before.has(t));
                const step = Math.min(ANIMATION_MS.bankPopStep, ANIMATION_MS.bankPopTotal / Math.max(1, added.length));
                await Promise.all(added.map((token, i) => token.animate([{ transform: 'scale(0)', opacity: 0 }, { transform: 'scale(1)', opacity: 1 }], { duration: ANIMATION_MS.bankPop, delay: i * step, easing: EASING.bankPop, fill: 'both' }).finished));
            },
        };
    }
    // `animalId` is the animal that gets the tokens.
    prepare(animalId, source) {
        if (!this.motion.enabled()) {
            return NO_FLIGHT;
        }
        const stack = this.stackOf(animalId);
        const from = this.sourceRect(source);
        if (stack === null || from === null) {
            return NO_FLIGHT;
        }
        const before = new Set(this.tokensIn(stack));
        return { run: () => this.fly(animalId, before, from) };
    }
    // Grazing: a red token flies from the middle to the Grazing trait card and fades out.
    // Call before the scene changes: the token leaves the bank then.
    prepareDestroy(traitCardId) {
        if (!this.motion.enabled()) {
            return NO_FLIGHT;
        }
        const from = this.sourceRect({ kind: 'bank' });
        const trait = this.root.querySelector(`.evo-trait[data-trait-card-id="${traitCardId}"]`);
        if (from === null || trait === null) {
            return NO_FLIGHT;
        }
        const to = trait.getBoundingClientRect();
        return { run: () => this.flyAway(from, to) };
    }
    async flyAway(from, to) {
        const ghost = document.createElement('div');
        ghost.className = 'evo-token-ghost';
        ghost.style.width = `${from.width}px`;
        ghost.style.height = `${from.height}px`;
        ghost.style.backgroundImage = `url("${this.art.token('red')}")`;
        this.motion.layer().appendChild(ghost);
        const x = to.left + (to.width - from.width) / 2;
        const y = to.top + (to.height - from.height) / 2;
        try {
            await ghost.animate([
                { transform: `translate(${from.left}px, ${from.top}px) scale(1)`, opacity: 1 },
                { transform: `translate(${x}px, ${y}px) scale(1)`, opacity: 1, offset: 0.7 },
                { transform: `translate(${x}px, ${y}px) scale(0.6)`, opacity: 0 },
            ], { duration: ANIMATION_MS.grazingFlight, easing: EASING.grazingFlight, fill: 'forwards' }).finished;
        }
        finally {
            ghost.remove();
        }
    }
    stackOf(animalId) {
        return this.root.querySelector(`.evo-animal[data-animal-id="${animalId}"]`)?.closest('.evo-animal-stack') ?? null;
    }
    tokensIn(stack) {
        return [...stack.querySelectorAll('.evo-token')];
    }
    bankTokens() {
        return [...this.root.querySelectorAll('.evo-bank-tokens .evo-token')];
    }
    sourceRect(source) {
        let el = null;
        if (source.kind === 'bank') {
            el = this.bankTokens().pop();
        }
        else if (source.kind === 'supply') {
            el = this.root.querySelector('.evo-supply .evo-token');
        }
        else {
            const stack = this.stackOf(source.animalId);
            el = stack === null ? null : this.tokensIn(stack).filter((t) => kindOf(t) === source.token).pop();
        }
        return el ? el.getBoundingClientRect() : null;
    }
    async fly(animalId, before, from) {
        const stack = this.stackOf(animalId);
        if (stack === null) {
            return;
        }
        const added = this.tokensIn(stack)
            .filter((t) => !before.has(t))
            .sort((a, b) => ORDER.indexOf(kindOf(a)) - ORDER.indexOf(kindOf(b)));
        added.forEach((t) => t.classList.add(HIDDEN));
        try {
            for (const token of added) {
                await this.flyOne(token, from);
                token.classList.remove(HIDDEN);
            }
        }
        finally {
            added.forEach((t) => t.classList.remove(HIDDEN));
        }
    }
    async flyOne(token, from) {
        const to = token.getBoundingClientRect();
        const ghost = document.createElement('div');
        ghost.className = 'evo-token-ghost';
        ghost.style.width = `${to.width}px`;
        ghost.style.height = `${to.height}px`;
        ghost.style.backgroundImage = `url("${this.art.token(kindOf(token))}")`;
        this.motion.layer().appendChild(ghost);
        const scale = from.width / to.width;
        const midX = (from.left + to.left) / 2;
        const midY = (from.top + to.top) / 2 - 30;
        try {
            await ghost.animate([
                { transform: `translate(${from.left}px, ${from.top}px) scale(${scale})` },
                { transform: `translate(${midX}px, ${midY}px) scale(1.25)`, offset: 0.5 },
                { transform: `translate(${to.left}px, ${to.top}px) scale(1)` },
            ], { duration: ANIMATION_MS.tokenFlight, easing: EASING.tokenFlight, fill: 'forwards' }).finished;
        }
        finally {
            ghost.remove();
        }
    }
}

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

const NO_SELECTION = {
    cards: false, selectedCardId: null, animals: {}, selectedAnimalId: null,
};

// Small DOM helpers. A view creates its elements once and only changes what differs.
// @see docs/spec/11-frontend.md
function create(tag, className = '') {
    const el = document.createElement(tag);
    if (className !== '') {
        el.className = className;
    }
    return el;
}
function setText(node, text) {
    if (node.textContent !== text) {
        node.textContent = text;
    }
}
function setAttr(el, name, value) {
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
function setClass(el, name, on) {
    if (el.classList.contains(name) !== on) {
        el.classList.toggle(name, on);
    }
}
function setBackground(el, url) {
    const wanted = url === null ? '' : `url("${url}")`;
    if (el.style.backgroundImage !== wanted) {
        el.style.backgroundImage = wanted;
    }
}
// Makes the element children of `parent` exactly `wanted`, in that order.
// Moves only what is out of place. The parent must hold no other element children.
function placeChildren(parent, wanted) {
    wanted.forEach((el, i) => {
        const at = parent.children[i];
        if (at !== el) {
            parent.insertBefore(el, at ?? null);
        }
    });
    while (parent.children.length > wanted.length) {
        parent.lastElementChild.remove();
    }
}
// Keeps one view per key. A view lives as long as its key stays in the data.
class ViewList {
    // `arrange` may add fixed elements around the views (the table puts the center between the seats).
    constructor(parent, make, arrange = (els) => els) {
        this.parent = parent;
        this.make = make;
        this.arrange = arrange;
        this.views = new Map();
    }
    sync(items, keyOf, update) {
        const next = new Map();
        for (const item of items) {
            const key = keyOf(item);
            const view = this.views.get(key) ?? this.make(key);
            update(view, item);
            next.set(key, view);
        }
        this.views = next;
        placeChildren(this.parent, this.arrange([...next.values()].map((v) => v.el)));
    }
    values() {
        return [...this.views.values()];
    }
}

// The arrow is this tall. Its left end is the middle of the attacker card, so it turns around that point.
const HEIGHT = 36;
// The tip stops this far before the middle of the target card, so the head is easy to see on the card.
const TIP_BACKOFF = 40;
const MIN_LENGTH = 24;
// A red arrow from the animal that attacks to the animal it attacks. It stays while the defender decides,
// swings to a new target when the attack is redirected, and fades when the attack is over.
// It lives in an overlay inside the scrolling field, so it moves with the field.
// @see docs/spec/12-implementation-plan.md (slice 16)
class AttackArrow {
    constructor(overlay, field, motion) {
        this.overlay = overlay;
        this.field = field;
        this.motion = motion;
        this.el = null;
        this.current = null;
        this.geometry = null;
        this.pending = Promise.resolve();
        // When the arrow was fully drawn, so a following step can wait until it has been seen long enough.
        this.shownAt = 0;
    }
    // Makes the arrow match the attack. Call after the table changed and its animals are in place.
    update(attack) {
        if (attack === null) {
            this.leave();
            return;
        }
        const geometry = this.measure(attack);
        if (geometry === null) {
            return;
        }
        const el = this.el;
        if (el === null) {
            this.appear(attack, geometry);
        }
        else if (this.current !== null && this.current.attackerId === attack.attackerId && this.current.targetId === attack.targetId) {
            this.place(el, geometry);
        }
        else {
            this.retarget(el, geometry);
        }
        this.current = attack;
    }
    // Draws it again at the same places (the table was resized or scrolled into a new layout).
    relayout() {
        if (this.el === null || this.current === null) {
            return;
        }
        const geometry = this.measure(this.current);
        if (geometry !== null) {
            this.place(this.el, geometry);
        }
    }
    // Resolves when the arrow has finished its last movement.
    settled() {
        return this.pending;
    }
    // Resolves when the arrow has been fully visible for `attackHold`. At once when there is no arrow.
    async hold() {
        await this.pending;
        if (this.el === null || !this.motion.enabled()) {
            return;
        }
        const wait = this.shownAt + ANIMATION_MS.attackHold - performance.now();
        if (wait > 0) {
            await this.motion.wait(wait);
        }
    }
    appear(attack, geometry) {
        const el = create('div', 'evo-attack-arrow');
        el.appendChild(create('div', 'evo-attack-shaft'));
        el.appendChild(create('div', 'evo-attack-head'));
        el.setAttribute('aria-hidden', 'true');
        this.place(el, geometry);
        this.overlay.appendChild(el);
        this.el = el;
        this.current = attack;
        if (!this.motion.enabled()) {
            return;
        }
        this.pending = el.animate([{ clipPath: 'inset(0 100% 0 0)' }, { clipPath: 'inset(0 0 0 0)' }], { duration: ANIMATION_MS.attackDraw, easing: EASING.attackDraw }).finished.then(() => {
            this.shownAt = performance.now();
        });
    }
    retarget(el, geometry) {
        const from = this.geometry;
        this.place(el, geometry);
        if (from === null || !this.motion.enabled()) {
            return;
        }
        this.pending = el.animate([
            { transform: from.transform, width: `${from.width}px` },
            { transform: geometry.transform, width: `${geometry.width}px` },
        ], { duration: ANIMATION_MS.attackRetarget, easing: EASING.attackRetarget }).finished;
    }
    leave() {
        const el = this.el;
        this.el = null;
        this.current = null;
        this.geometry = null;
        if (el === null) {
            return;
        }
        if (!this.motion.enabled()) {
            el.remove();
            return;
        }
        this.pending = el.animate([{ opacity: 1 }, { opacity: 0 }], { duration: ANIMATION_MS.attackFade, fill: 'forwards' })
            .finished.finally(() => el.remove());
    }
    place(el, geometry) {
        el.style.transform = geometry.transform;
        el.style.width = `${geometry.width}px`;
        this.geometry = geometry;
    }
    // From the middle of the attacker card to just before the middle of the target card,
    // in the coordinates of the scrolling field.
    measure(attack) {
        const from = this.center(attack.attackerId);
        const to = this.center(attack.targetId);
        if (from === null || to === null) {
            return null;
        }
        const dx = to.x - from.x;
        const dy = to.y - from.y;
        const distance = Math.hypot(dx, dy);
        const angle = (Math.atan2(dy, dx) * 180) / Math.PI;
        return {
            transform: `translate(${from.x}px, ${from.y - HEIGHT / 2}px) rotate(${angle}deg)`,
            width: Math.max(MIN_LENGTH, distance - TIP_BACKOFF),
        };
    }
    center(animalId) {
        const card = this.field.querySelector(`.evo-animal[data-animal-id="${animalId}"]`);
        if (card === null) {
            return null;
        }
        const base = logicalRect(this.field);
        const rect = logicalRect(card);
        return {
            x: rect.left + rect.width / 2 - base.left + this.field.scrollLeft,
            y: rect.top + rect.height / 2 - base.top + this.field.scrollTop,
        };
    }
}

// A pile of card backs with a big number: the deck, a hand, or a discard pile.
// Hand: fanned and tilted. Discard: flat and dimmed. Deck: straight stack.
// @see docs/spec/11-frontend.md ("Piles")
class PileView {
    constructor(kind, label, title) {
        this.count = create('span', 'evo-pile-count');
        this.el = create('div', `evo-pile evo-pile-${kind}`);
        this.el.title = title;
        const stack = create('div', 'evo-pile-stack');
        stack.appendChild(this.count);
        const caption = create('span', 'evo-pile-label');
        setText(caption, label);
        this.el.append(stack, caption);
    }
    update(size) {
        setText(this.count, String(size));
        setClass(this.el, 'evo-pile-empty', size === 0);
    }
}

// One food token. The picture comes from the CSS (img/tokens).
class TokenView {
    constructor(kind) {
        this.el = create('span', `evo-token evo-token-${kind}`);
        setAttr(this.el, 'title', kind === 'red' ? _('Red food token (from the food bank)') : _('Blue food token (from a trait)'));
        setAttr(this.el, 'aria-hidden', 'true');
    }
}

function labeled(valueId) {
    const el = create('span');
    const label = document.createTextNode('');
    const value = create('b');
    if (valueId !== null) {
        value.id = valueId;
    }
    el.append(label, value);
    return { el, label, value };
}
// The middle of the table: turn number, deck pile, food bank and the blue token supply.
// @see docs/spec/11-frontend.md ("Seat layout")
class CenterView {
    constructor() {
        this.el = create('div', 'evo-center');
        this.turn = labeled(null);
        this.lastTurn = create('span', 'evo-last-turn');
        this.head = create('div', 'evo-center-head');
        this.things = create('div', 'evo-center-things');
        this.deck = new PileView('deck', _('Deck'), _('Cards in the deck'));
        this.bank = create('div', 'evo-bank');
        this.bankTokens = create('div', 'evo-bank-tokens');
        this.bankLabel = labeled('evo-food-bank');
        this.tokens = new ViewList(this.bankTokens, () => new TokenView('red'));
        this.supply = create('div', 'evo-supply');
        this.supplyToken = new TokenView('blue');
        this.supplyLabel = create('span', 'evo-supply-label');
        this.deck.el.querySelector('.evo-pile-count')?.setAttribute('id', 'evo-deck-count');
        this.bankLabel.el.className = 'evo-bank-label';
        this.supply.append(this.supplyToken.el, this.supplyLabel);
        placeChildren(this.bank, [this.bankTokens, this.bankLabel.el]);
        placeChildren(this.things, [this.deck.el, this.bank, this.supply]);
    }
    update(board) {
        this.turn.label.data = `${_('Turn')} `;
        setText(this.turn.value, String(board.turnNo));
        setText(this.lastTurn, _('Last turn'));
        placeChildren(this.head, [this.turn.el, ...(board.lastTurn ? [this.lastTurn] : [])]);
        this.deck.update(board.deckCount);
        this.tokens.sync(Array.from({ length: board.foodBank }, (_x, i) => i), (i) => `bank:${i}`, () => undefined);
        this.bankLabel.label.data = `${_('Food bank')} `;
        setText(this.bankLabel.value, String(board.foodBank));
        setText(this.supplyLabel, _('Blue tokens'));
        this.supply.title = _('Blue tokens come from traits');
        placeChildren(this.el, [this.head, this.things]);
    }
}

// @see docs/spec/11-frontend.md
const SHOW_TRAIT_NAMES = false;
const LINK_COLORS = {
    communication: '#3b7dd8',
    cooperation: '#2e8b57',
    symbiosis: '#d4a017',
};
const LINK_DEFAULT_COLOR = '#555555';
function linkColor(traitId) {
    return LINK_COLORS[traitId] ?? LINK_DEFAULT_COLOR;
}
// Player colors come from BGA. Only a plain hex color goes into a style.
function safeColor(color) {
    return /^[0-9a-fA-F]{6}$/.test(color) ? color : '000000';
}
// Card types come from our own catalog. Anything else falls back to the blank card.
function safeType(type) {
    return /^[a-z0-9_]+$/.test(type) ? type : 'blank';
}

class HandCardView {
    constructor(art) {
        this.art = art;
        this.el = create('div', 'evo-card');
        this.label = create('span', 'evo-card-label');
        this.info = create('div', 'evo-card-info');
        setAttr(this.el, 'role', 'button');
        setAttr(this.info, 'role', 'button');
    }
    update(card, input) {
        const type = safeType(card.type);
        const url = this.art.front(type);
        setClass(this.el, 'evo-selectable', input.selection.cards);
        setClass(this.el, 'evo-selected', input.selection.selectedCardId === card.id);
        setClass(this.el, 'evo-card-blank', url === null);
        setAttr(this.el, 'data-card-id', String(card.id));
        setAttr(this.el, 'data-zoom-type', type);
        setBackground(this.el, url);
        setText(this.label, _('Blank card'));
        setText(this.info, 'i');
        setAttr(this.info, 'title', _('Show the card'));
        setAttr(this.info, 'aria-label', _('Show the card'));
        placeChildren(this.el, url === null ? [this.label] : [this.info]);
    }
}
class EmptyHandView {
    constructor() {
        this.el = create('div', 'evo-empty');
    }
}
// My hand.
class HandView {
    constructor(art) {
        this.el = create('div', 'evo-hand-area');
        this.title = create('div', 'evo-hand-title');
        this.cards = create('div', 'evo-hand');
        this.empty = new EmptyHandView();
        this.list = new ViewList(this.cards, (key) => (key === 'empty' ? this.empty : new HandCardView(art)));
    }
    update(input) {
        const hand = input.board.hand;
        setText(this.title, _('My hand'));
        if (hand.length === 0) {
            this.list.sync(['empty'], (k) => k, () => setText(this.empty.el, _('No cards')));
        }
        else {
            this.list.sync(hand, (c) => `card:${c.id}`, (view, c) => view.update(c, input));
        }
        placeChildren(this.el, [this.title, this.cards]);
    }
}

// Where the other players sit around the table on a wide screen.
// Seats are spaced evenly on an oval. The turn order after me runs up the left side,
// over the top and down the right side (clockwise on screen). Screen-only code, never rules.
// @see docs/spec/11-frontend.md ("Seat layout")
// `players` counts everybody, me included. Returns one slot per other player, in turn order after me.
// Ring of 2: one column. Ring of 3: two columns. 4 or more: three columns and rows 1 (top) to 4 (low).
function ringSlots(players) {
    if (players <= 2) {
        return players === 2 ? [{ col: 1, row: 1 }] : [];
    }
    if (players === 3) {
        return [{ col: 1, row: 1 }, { col: 2, row: 1 }];
    }
    const slots = [];
    for (let i = 1; i < players; i++) {
        const angle = (2 * Math.PI * i) / players;
        const x = -Math.sin(angle); // mirrored: the next player is on the left
        const y = Math.cos(angle);
        const col = x < -0.3 ? 1 : x > 0.3 ? 3 : 2;
        const row = y <= -0.9 ? 1 : y <= -0.45 ? 2 : y < 0.45 ? 3 : 4;
        slots.push({ col, row });
    }
    return slots;
}
function ringClass(players) {
    return players <= 2 ? 'evo-ring-2' : players === 3 ? 'evo-ring-3' : 'evo-ring-n';
}

// The visible strip of one trait card under an animal.
// @see docs/spec/11-frontend.md
class TraitStripView {
    constructor(cards) {
        this.cards = cards;
        this.el = create('div', 'evo-trait');
        this.art = create('div', 'evo-strip-art');
        this.label = create('span', 'evo-trait-name');
        this.fat = create('span', 'evo-token evo-token-fat');
    }
    // `up` is the number of strips between this card and the top of the stack: 0 for the newest trait,
    // 1 for the one before, and so on. An older card lies above a newer one (higher z-index), so it hides
    // the lower part of the newer card.
    place(up) {
        this.el.style.setProperty('--evo-up', String(up));
        this.el.style.zIndex = String(up + 1);
    }
    update(t, selectable) {
        const type = safeType(t.cardType);
        const url = this.cards.front(type);
        const name = traitName(t.traitId);
        setClass(this.el, 'evo-used', t.used || t.resting);
        setClass(this.el, 'evo-selectable', selectable.includes(t.cardId));
        setAttr(this.el, 'data-trait-card-id', String(t.cardId));
        setAttr(this.el, 'data-zoom-type', type);
        setAttr(this.el, 'data-zoom-face', t.face);
        setAttr(this.el, 'title', name);
        setAttr(this.el, 'aria-label', name);
        setClass(this.art, 'evo-face-bottom', t.face === 'bottom');
        setBackground(this.art, url);
        setText(this.label, name);
        const showFat = t.traitId === 'fat_tissue' && t.fat;
        setAttr(this.fat, 'title', _('Fat token: can become food later'));
        setAttr(this.fat, 'aria-label', _('Fat'));
        placeChildren(this.el, [
            ...(url === null ? [] : [this.art]),
            ...(SHOW_TRAIT_NAMES || url === null ? [this.label] : []),
            ...(showFat ? [this.fat] : []),
        ]);
    }
}
// A pairwise card, drawn as a strip in a lane under the animal row.
class LinkStripView {
    constructor(cards) {
        this.cards = cards;
        this.el = create('div', 'evo-trait evo-link-strip');
        this.art = create('div', 'evo-strip-art');
        this.label = create('span', 'evo-trait-name');
    }
    update(l, selectable) {
        const type = safeType(l.cardType);
        const url = this.cards.front(type);
        const name = traitName(l.traitId);
        setClass(this.el, 'evo-selectable', selectable.includes(l.cardId));
        setAttr(this.el, 'data-link-card-id', String(l.cardId));
        setAttr(this.el, 'data-trait-card-id', String(l.cardId));
        setAttr(this.el, 'data-zoom-type', type);
        setAttr(this.el, 'data-zoom-face', l.face);
        setAttr(this.el, 'title', name);
        setAttr(this.el, 'aria-label', name);
        this.el.style.borderColor = linkColor(l.traitId);
        setClass(this.art, 'evo-face-bottom', l.face === 'bottom');
        setBackground(this.art, url);
        setText(this.label, name);
        placeChildren(this.el, [url === null ? this.label : this.art]);
    }
}

// The animal card itself (card back) with its food tokens.
class AnimalCardView {
    constructor() {
        this.el = create('div', 'evo-animal');
        this.tokenBox = create('div', 'evo-tokens');
        this.poisoned = create('div', 'evo-poisoned');
        this.foodLabel = create('div', 'evo-food-label');
        this.tokens = new ViewList(this.tokenBox, (key) => new TokenView(key.startsWith('red') ? 'red' : 'blue'));
        setAttr(this.el, 'role', 'button');
        setText(this.poisoned, '☠');
    }
    update(a, selection, board) {
        const mark = selection.animals[a.id];
        for (const m of ['feed', 'place', 'attacker', 'target']) {
            setClass(this.el, `evo-mark-${m}`, m === mark);
        }
        setClass(this.el, 'evo-fed', isFed(a));
        setClass(this.el, 'evo-selectable', mark !== undefined);
        setClass(this.el, 'evo-selected', selection.selectedAnimalId === a.id);
        setAttr(this.el, 'data-animal-id', String(a.id));
        const label = `${a.red + a.blue}/${a.foodNeed}`;
        setAttr(this.el, 'aria-label', `${_('Animal')} ${label}`);
        setText(this.foodLabel, label);
        setAttr(this.poisoned, 'title', _('Will die of poison'));
        setAttr(this.poisoned, 'role', 'button');
        const kinds = [
            ...Array.from({ length: a.red }, (_x, i) => `red:${i}`),
            ...Array.from({ length: a.blue }, (_x, i) => `blue:${i}`),
        ];
        this.tokens.sync(kinds, (key) => key, () => undefined);
        placeChildren(this.el, [
            this.tokenBox,
            ...(board.poisoned.includes(a.id) ? [this.poisoned] : []),
            this.foodLabel,
        ]);
    }
}
// One animal with its trait strips above it. Keys are card ids, so a strip keeps its element
// while the animal changes around it.
class AnimalStackView {
    constructor(art) {
        this.el = create('div', 'evo-animal-stack');
        this.card = new AnimalCardView();
        this.parts = new ViewList(this.el, (key) => (key === 'animal' ? this.card : new TraitStripView(art)));
    }
    update(a, selection, board) {
        const items = [...[...a.traits].reverse().map((t) => `trait:${t.cardId}`), 'animal'];
        const byKey = new Map(a.traits.map((t) => [`trait:${t.cardId}`, t]));
        // The newest trait is first in `items`: it is at the top of the stack (up 0). The oldest is next to the animal.
        const upOf = new Map(items.map((key, i) => [key, i]));
        this.el.style.setProperty('--evo-traits', String(a.traits.length));
        this.parts.sync(items, (key) => key, (view, key) => {
            if (view instanceof TraitStripView) {
                view.place(upOf.get(key) ?? 0);
                view.update(byKey.get(key), selection.traits ?? []);
            }
            else {
                this.card.update(a, selection, board);
            }
        });
    }
}

// @see docs/spec/11-frontend.md
function entryKey(cardId, animalId) {
    return `${cardId}:${animalId}`;
}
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

const SVG_NS = 'http://www.w3.org/2000/svg';
// Lines end this many pixels below the animal box (see the line drawing below).
const ICON_OFFSET = 2;
// Where a line enters an animal: the entry points of an animal are spread along its bottom edge.
function entryX(layout, base, cardId, animalId, box) {
    const slot = layout.entries.get(entryKey(cardId, animalId)) ?? { index: 0, count: 1 };
    return box.left - base.left + ((slot.index + 1) * box.width) / (slot.count + 1);
}
class EmptyView {
    constructor() {
        this.el = create('div', 'evo-empty');
    }
}
// One player's area: name, animal row, and the lanes with link lines under the row.
// @see docs/spec/11-frontend.md
class SeatView {
    constructor(cards) {
        this.cards = cards;
        this.el = create('div', 'evo-player');
        this.head = create('div', 'evo-player-head');
        this.name = create('b');
        this.passed = create('span', 'evo-passed');
        this.firstMarker = create('span', 'evo-first-marker');
        this.body = create('div', 'evo-player-body');
        this.piles = create('div', 'evo-piles');
        this.handPile = new PileView('hand', _('Hand'), _('Cards in hand'));
        this.discardPile = new PileView('discard', _('Discard'), _('Cards in the discard pile'));
        this.row = create('div', 'evo-row');
        this.inner = create('div', 'evo-row-inner');
        this.animalBox = create('div', 'evo-animals');
        this.lanes = create('div', 'evo-lanes');
        this.lines = document.createElementNS(SVG_NS, 'svg');
        this.roles = create('div', 'evo-link-roles');
        this.empty = new EmptyView();
        this.seatAnimals = [];
        this.seatLinks = [];
        this.animals = new ViewList(this.animalBox, (key) => (key === 'empty' ? this.empty : new AnimalStackView(cards)));
        this.strips = new ViewList(this.lanes, () => new LinkStripView(cards));
        this.row.appendChild(this.inner);
        this.lines.setAttribute('class', 'evo-link-lines');
        this.lines.setAttribute('aria-hidden', 'true');
        setText(this.passed, _('Passed'));
        setText(this.firstMarker, _('First player'));
        this.firstMarker.title = _('The turn starts with this player');
    }
    update(input, p) {
        const { board, selection } = input;
        const animals = animalsOf(board, p.id);
        const ids = new Set(animals.map((a) => a.id));
        const links = board.links.filter((l) => ids.has(l.animalA) && ids.has(l.animalB));
        this.seatAnimals = animals;
        this.seatLinks = links;
        setClass(this.el, 'evo-me', input.meId === p.id);
        setClass(this.el, 'evo-first', board.firstPlayerId === p.id);
        this.el.dataset.playerId = String(p.id);
        this.head.style.borderColor = `#${safeColor(p.color)}`;
        this.name.style.color = `#${safeColor(p.color)}`;
        setText(this.name, p.name);
        placeChildren(this.head, [
            this.name,
            ...(board.firstPlayerId === p.id ? [this.firstMarker] : []),
            ...(board.passed.includes(p.id) ? [this.passed] : []),
        ]);
        // I see my own hand below the table, so only the other seats show a hand pile.
        this.handPile.update(board.handCounts[p.id] ?? 0);
        this.discardPile.update(board.discardCounts[p.id] ?? 0);
        placeChildren(this.piles, [this.discardPile.el, ...(input.meId === p.id ? [] : [this.handPile.el])]);
        this.inner.dataset.rowPlayer = String(p.id);
        if (animals.length === 0) {
            this.animals.sync(['empty'], (k) => k, () => setText(this.empty.el, _('No animals')));
        }
        else {
            this.animals.sync(animals, (a) => `animal:${a.id}`, (view, a) => view.update(a, selection, board));
        }
        this.strips.sync(links, (l) => `link:${l.cardId}`, (view, l) => view.update(l, selection.traits ?? []));
        placeChildren(this.inner, [this.animalBox, ...(links.length === 0 ? [] : [this.lanes, this.lines, this.roles])]);
        placeChildren(this.body, [this.piles, this.row]);
        placeChildren(this.el, [this.head, this.body]);
    }
    // Measures the animals and strips, then places the strips and draws the lines.
    // Call after the row is in the page. Lanes and lines are screen-only code, never rules.
    layoutLinks() {
        const animals = this.seatAnimals;
        const links = this.seatLinks;
        if (links.length === 0) {
            return;
        }
        const layout = layoutRow(animals.map((a) => a.id), links);
        const base = logicalRect(this.inner);
        const boxes = new Map();
        this.inner.querySelectorAll('.evo-animal[data-animal-id]').forEach((el) => {
            boxes.set(Number(el.dataset.animalId), logicalRect(el));
        });
        const firstStrip = this.lanes.querySelector('[data-link-card-id]');
        const stripH = firstStrip?.offsetHeight ?? 20;
        const stripW = firstStrip?.offsetWidth ?? 64;
        // The first row starts at the top of the lanes box. The gap to the animals is the margin of the box (CSS).
        const laneH = stripH + TABLE_LAYOUT.pairwiseGapBetweenRows;
        this.lanes.style.height = `${layout.lanes * laneH - TABLE_LAYOUT.pairwiseGapBetweenRows}px`;
        // The Symbiosis pictures sit right under the animals, on the vertical lines. Only lines are there, never a strip.
        // A row with a directed link gets room for them: the lanes start below the pictures.
        const iconH = stripH * TABLE_LAYOUT.symbiosisIconSize;
        const iconRoom = ICON_OFFSET + 2 * TABLE_LAYOUT.symbiosisIconGap + iconH;
        const hasIcons = links.some((l) => l.directed);
        this.lanes.style.marginTop = hasIcons ? `${Math.max(TABLE_LAYOUT.pairwiseGapToAnimals, iconRoom)}px` : '';
        const lanesTop = logicalRect(this.lanes).top - base.top;
        const centers = this.stripCenters(links, layout, boxes, base, stripW);
        const paths = [];
        const roles = [];
        for (const link of links) {
            const a = boxes.get(link.animalA);
            const b = boxes.get(link.animalB);
            const strip = this.lanes.querySelector(`[data-link-card-id="${link.cardId}"]`);
            if (!a || !b || !strip) {
                continue;
            }
            const lane = layout.links.get(link.cardId)?.lane ?? 0;
            const xa = entryX(layout, base, link.cardId, link.animalA, a);
            const xb = entryX(layout, base, link.cardId, link.animalB, b);
            // The strip is centered between the two points where its lines enter the animals (not between the
            // animal centers: with several links the entry points are not at the centers). Links of one lane that
            // would touch are pushed apart by `stripGapInLane`.
            const center = centers.get(link.cardId) ?? (xa + xb) / 2;
            const top = lane * laneH;
            strip.style.left = `${center - stripW / 2}px`;
            strip.style.top = `${top}px`;
            const y = lanesTop + top + stripH / 2;
            const line = (x, box) => {
                const path = document.createElementNS(SVG_NS, 'path');
                path.setAttribute('d', `M${center},${y} H${x} V${box.bottom - base.top + 2}`);
                path.setAttribute('stroke', linkColor(link.traitId));
                return path;
            };
            paths.push(line(xa, a), line(xb, b));
            if (link.directed) {
                // A directed link (Symbiosis): a picture on each vertical line, under the animal, says which animal is which.
                const at = (box) => box.bottom - base.top + ICON_OFFSET
                    + TABLE_LAYOUT.symbiosisIconGap + (stripH * TABLE_LAYOUT.symbiosisIconSize) / 2;
                roles.push(this.roleIcon('symbiont', xa, at(a)), this.roleIcon('protected', xb, at(b)));
            }
        }
        this.lines.replaceChildren(...paths);
        this.roles.replaceChildren(...roles);
    }
    // Where each strip is centered: halfway between the two points where its lines enter the animals.
    // In one lane, two strips never overlap: the right one moves right when needed.
    stripCenters(links, layout, boxes, base, stripW) {
        const wanted = links
            .filter((l) => boxes.has(l.animalA) && boxes.has(l.animalB))
            .map((l) => ({
            cardId: l.cardId,
            lane: layout.links.get(l.cardId)?.lane ?? 0,
            center: (entryX(layout, base, l.cardId, l.animalA, boxes.get(l.animalA))
                + entryX(layout, base, l.cardId, l.animalB, boxes.get(l.animalB))) / 2,
        }))
            .sort((x, y) => x.lane - y.lane || x.center - y.center);
        const centers = new Map();
        let lane = -1;
        let nextFree = 0;
        for (const item of wanted) {
            if (item.lane !== lane) {
                lane = item.lane;
                nextFree = -Infinity;
            }
            const center = Math.max(item.center, nextFree + stripW / 2);
            centers.set(item.cardId, center);
            nextFree = center + stripW / 2 + TABLE_LAYOUT.pairwiseGapBetweenStripsInLane;
        }
        return centers;
    }
    // The first animal of a directed link is the symbiont (it protects), the second is the protected one.
    // Tap the picture to read what the animal does (the note of TableView).
    roleIcon(role, x, y) {
        const icon = create('button', `evo-link-role evo-role-${role}`);
        const text = role === 'symbiont'
            ? _('Symbiont. While it lives, its partner cannot be attacked. The partner can take food only after the symbiont has been fed.')
            : _('Protected animal. It cannot be attacked while its symbiont lives. It can take food only after the symbiont has been fed.');
        icon.dataset.note = text;
        icon.setAttribute('aria-label', text);
        icon.style.left = `${x}px`;
        icon.style.top = `${y}px`;
        setBackground(icon, this.cards.symbiosisRole(role));
        return icon;
    }
}

// The table as a scene that lives for the whole game. `sync` moves it to the new state:
// it creates what is new, updates what stays, and removes what is gone.
// Seats and the center sit in one box. On a narrow screen it is a column (furthest player on top,
// then the next players, the center, me). On a wide screen it is a grid with the seats on an oval.
// @see docs/spec/11-frontend.md
class TableScene {
    constructor(root, art, motion) {
        this.root = root;
        this.center = new CenterView();
        this.field = create('div', 'evo-field');
        this.lastFieldWidth = 0;
        this.playersBox = create('div', 'evo-players');
        this.attackLayer = create('div', 'evo-attack-layer');
        applyTableLayout(root);
        this.arrow = new AttackArrow(this.attackLayer, this.field, motion);
        this.seats = new ViewList(this.playersBox, () => new SeatView(art), (els) => (els.length === 0 ? [this.center.el] : [...els.slice(0, -1), this.center.el, els[els.length - 1]]));
        this.hand = new HandView(art);
    }
    // `measure` is false only for the drift check, which builds a scene that is not in the page.
    sync(input, measure = true) {
        const { bottom, others } = TableScene.split(input);
        const slots = ringSlots(input.seats.length);
        const slotOf = new Map(others.map((p, i) => [p.id, slots[i]]));
        this.center.update(input.board);
        for (const cls of ['evo-ring-2', 'evo-ring-3', 'evo-ring-n']) {
            setClass(this.playersBox, cls, cls === ringClass(input.seats.length));
        }
        const order = [...others].reverse();
        if (bottom !== undefined) {
            order.push(bottom);
        }
        this.seats.sync(order, (p) => `seat:${p.id}`, (view, p) => {
            view.update(input, p);
            const slot = slotOf.get(p.id);
            setClass(view.el, 'evo-bottom', slot === undefined);
            view.el.style.setProperty('--evo-col', String(slot?.col ?? 1));
            view.el.style.setProperty('--evo-row', String(slot?.row ?? 1));
        });
        if (input.meId !== null) {
            this.hand.update(input);
        }
        placeChildren(this.field, [this.playersBox, this.attackLayer]);
        placeChildren(this.root, [
            this.field,
            ...(input.meId === null ? [] : [this.hand.el]),
        ]);
        if (measure) {
            this.layoutLinks();
            this.arrow.update(input.board.attack ?? null);
        }
    }
    // Called after every sync and on resize. Screen-only measuring, never rules.
    layoutLinks() {
        this.centerWhenWider();
        this.seats.values().forEach((seat) => seat.layoutLinks());
        this.arrow.relayout();
    }
    // Seats are centered in the field. The field grows and shrinks around its middle, so the view
    // moves by half of the change: what the player sees stays where it is. The first time, the view
    // goes to the middle of the field.
    centerWhenWider() {
        const width = this.field.scrollWidth;
        if (width === this.lastFieldWidth) {
            return;
        }
        this.field.scrollLeft = this.lastFieldWidth === 0
            ? (width - this.field.clientWidth) / 2
            : this.field.scrollLeft + (width - this.lastFieldWidth) / 2;
        this.lastFieldWidth = width;
    }
    // The bottom seat is me. A spectator sees the first seat at the bottom.
    static split(input) {
        const bottom = input.meId === null
            ? input.seats[0]
            : input.seats.find((p) => p.id === input.meId) ?? input.seats[input.seats.length - 1];
        return { bottom, others: input.seats.filter((p) => p !== bottom) };
    }
}

// Dev check: build a fresh scene from the same state and compare it to the live scene.
// A difference means an update missed something. Turn it on in the browser console with
// localStorage.setItem('evo_debug', '1'). It never changes the live scene.
// @see docs/spec/11-frontend.md
function driftCheckEnabled() {
    try {
        return window.localStorage.getItem('evo_debug') === '1';
    }
    catch {
        return false;
    }
}
// Measured values (strip places, lane height, line paths) differ by design, so they are cleared first.
function normalized(root) {
    const copy = root.cloneNode(true);
    copy.querySelectorAll('.evo-lanes').forEach((el) => el.removeAttribute('style'));
    copy.querySelectorAll('.evo-link-strip').forEach((el) => {
        el.style.removeProperty('left');
        el.style.removeProperty('top');
    });
    copy.querySelectorAll('.evo-link-lines, .evo-attack-layer').forEach((el) => el.replaceChildren());
    return copy;
}
// Class order does not matter, only the set.
function sortedClasses(value) {
    return value.split(/\s+/).filter(Boolean).sort().join(' ');
}
function firstDifference(a, b, path) {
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
function findDrift(live, input, art) {
    const probe = document.createElement('div');
    new TableScene(probe, art, new Motion(() => false)).sync(input, false);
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

// The parts of the table that slide from their old place to their new one when the scene changes.
// A part is a unit with its own id, so it can be found again after the scene is rebuilt.
const TRACKED = [
    '.evo-player',
    '.evo-player-head',
    '.evo-piles',
    '.evo-animal-stack',
    '.evo-trait:not(.evo-link-strip)[data-trait-card-id]',
    '.evo-link-strip[data-link-card-id]',
    '.evo-center',
    '.evo-hand-area',
    '.evo-card[data-card-id]',
].join(',');
// A move smaller than this (in px) is not worth an animation.
const MIN_MOVE = 0.5;
const NO_SLIDE = { play: () => undefined };
// Everything on the table glides to its new place when the scene changes, so nothing jumps (owner, 2026-12-10).
// Use: `capture` before the scene changes, change the scene, then `play`. `play` only schedules the slide for the end
// of the current task. The flights read where their targets are during that task, so they read the final places.
// A part inside another moving part is moved by the difference only, so it is not moved twice.
// @see docs/spec/11-frontend.md ("Layout slide")
class LayoutSlide {
    constructor(root, motion) {
        this.root = root;
        this.motion = motion;
        this.running = [];
        this.pending = null;
    }
    capture() {
        // Where things are now includes a slide that is still running: a new slide starts from there.
        const spots = this.measure();
        const height = logicalRect(this.root).height;
        this.running.forEach((a) => a.cancel());
        this.running = [];
        if (!this.motion.enabled()) {
            this.pending = null;
            return NO_SLIDE;
        }
        if (this.pending !== null) {
            // Two changes in one task: the slide starts from the first old places.
            return NO_SLIDE;
        }
        const before = { spots, height };
        this.pending = before;
        return { play: () => queueMicrotask(() => this.run(before)) };
    }
    measure() {
        const spots = new Map();
        this.root.querySelectorAll(TRACKED).forEach((el) => {
            const key = LayoutSlide.keyOf(el);
            if (key !== null) {
                spots.set(key, { el, rect: logicalRect(el) });
            }
        });
        return spots;
    }
    static keyOf(el) {
        const seat = el.closest('.evo-player')?.dataset.playerId;
        if (el.classList.contains('evo-player')) {
            return `player:${seat}`;
        }
        if (el.classList.contains('evo-player-head')) {
            return `head:${seat}`;
        }
        if (el.classList.contains('evo-piles')) {
            return `piles:${seat}`;
        }
        if (el.classList.contains('evo-animal-stack')) {
            const id = el.querySelector('.evo-animal')?.dataset.animalId;
            return id === undefined ? null : `animal:${id}`;
        }
        if (el.classList.contains('evo-link-strip')) {
            return `link:${el.dataset.linkCardId}`;
        }
        if (el.classList.contains('evo-trait')) {
            return `trait:${el.dataset.traitCardId}`;
        }
        if (el.classList.contains('evo-center')) {
            return 'center';
        }
        if (el.classList.contains('evo-hand-area')) {
            return 'hand';
        }
        return el.dataset.cardId === undefined ? null : `card:${el.dataset.cardId}`;
    }
    run(before) {
        if (this.pending === before) {
            this.pending = null;
        }
        // The move of each part in screen units: where it was minus where it is.
        const moves = new Map();
        this.measure().forEach((now, key) => {
            const old = before.spots.get(key);
            if (old !== undefined) {
                moves.set(now.el, { dx: old.rect.left - now.rect.left, dy: old.rect.top - now.rect.top });
            }
        });
        const movedSeats = new Set();
        moves.forEach((move, el) => {
            // The part moves with its parent part already. It slides by the rest only.
            let own = move;
            for (let up = el.parentElement; up !== null; up = up.parentElement) {
                const parentMove = moves.get(up);
                if (parentMove !== undefined) {
                    own = { dx: move.dx - parentMove.dx, dy: move.dy - parentMove.dy };
                    break;
                }
            }
            if (Math.abs(own.dx) < MIN_MOVE && Math.abs(own.dy) < MIN_MOVE) {
                return;
            }
            // `add` keeps a transform that the style already has (a selected card is lifted).
            this.running.push(el.animate([{ transform: `translate(${own.dx}px, ${own.dy}px)` }, { transform: 'translate(0px, 0px)' }], { duration: ANIMATION_MS.rowSlide, easing: EASING.rowSlide, composite: 'add' }));
            const seat = el.closest('.evo-player');
            if (seat !== null && seat !== el) {
                movedSeats.add(seat);
            }
        });
        // The lines between pairwise cards are drawn for the final places. They fade in when the animals arrive.
        movedSeats.forEach((seat) => {
            seat.querySelectorAll('.evo-link-lines').forEach((lines) => {
                this.running.push(lines.animate([{ opacity: 0, offset: 0 }, { opacity: 0, offset: 0.7 }, { opacity: 1, offset: 1 }], { duration: ANIMATION_MS.rowSlide, easing: 'linear' }));
            });
        });
        // The table grows or shrinks smoothly, so the page below it does not jump.
        const height = logicalRect(this.root).height;
        if (before.spots.size > 0 && Math.abs(height - before.height) > MIN_MOVE) {
            this.running.push(this.root.animate([{ height: `${before.height}px` }, { height: `${height}px` }], { duration: ANIMATION_MS.rowSlide, easing: EASING.rowSlide }));
        }
    }
}

// Click handling and the zoom layer around the table scene.
// @see docs/spec/11-frontend.md
class TableView {
    constructor(root, art, motion, handlers) {
        this.root = root;
        this.art = art;
        this.scene = new TableScene(root, art, motion);
        this.slide = new LayoutSlide(root, motion);
        this.zoom = document.createElement('div');
        this.zoom.className = 'evo-zoom';
        this.zoom.hidden = true;
        document.body.appendChild(this.zoom);
        this.zoom.addEventListener('click', () => { this.zoom.hidden = true; });
        window.addEventListener('resize', () => this.scene.layoutLinks());
        this.root.addEventListener('click', (event) => {
            const target = event.target;
            if (target.closest('.evo-poisoned')) {
                this.showNote(_('This animal ate a poisonous animal. It will die in the extinction phase.'));
                return;
            }
            const roleNote = target.closest('[data-note]');
            if (roleNote) {
                this.showNote(roleNote.dataset.note ?? '');
                return;
            }
            const info = target.closest('.evo-card-info');
            if (info) {
                const owner = info.closest('[data-zoom-type]');
                this.showZoom(owner?.dataset.zoomType ?? 'blank', false);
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
            const zoomable = target.closest('[data-zoom-type]');
            if (zoomable) {
                this.showZoom(zoomable.dataset.zoomType ?? 'blank', zoomable.dataset.zoomFace === 'bottom');
            }
        });
    }
    // Waits until the attack arrow has been fully visible for a while (the next step of the attack comes after).
    holdAttackArrow() {
        return this.scene.arrow.hold();
    }
    // Waits until the attack arrow has finished moving or fading.
    attackArrowSettled() {
        return this.scene.arrow.settled();
    }
    // `layout` is false when only the selection changed (a click, a new input state). The board is the same, so
    // nothing moves: the classes are updated, and the slide, the link layout and the arrow are skipped.
    sync(input, layout = true) {
        const slide = layout ? this.slide.capture() : null;
        this.scene.sync(input, layout);
        slide?.play();
        if (driftCheckEnabled()) {
            const drift = findDrift(this.root, input, this.art);
            if (drift !== null) {
                console.warn(`[evolution] screen differs from a fresh build: ${drift}`);
            }
        }
    }
    showNote(text) {
        const note = document.createElement('div');
        note.className = 'evo-note';
        const p = document.createElement('p');
        p.textContent = text;
        const close = document.createElement('button');
        close.textContent = _('Close');
        close.addEventListener('click', () => { this.zoom.hidden = true; });
        note.append(p, close);
        note.addEventListener('click', (event) => event.stopPropagation());
        this.zoom.replaceChildren(note);
        this.zoom.hidden = false;
    }
    // Every zoomed card has a button that turns it, to read the other side. The turn is only in this view.
    showZoom(type, bottom) {
        const url = this.art.front(safeType(type));
        if (url === null) {
            return;
        }
        const card = document.createElement('div');
        card.className = `evo-zoom-card${bottom ? ' evo-face-bottom' : ''}`;
        card.style.backgroundImage = `url("${url}")`;
        // The frame does not turn, so the shadow stays put when the card turns.
        const frame = document.createElement('div');
        frame.className = 'evo-zoom-frame';
        frame.append(card);
        const turn = document.createElement('button');
        turn.className = 'evo-zoom-turn';
        turn.textContent = '\u27F3';
        turn.title = _('Turn the card');
        turn.setAttribute('aria-label', _('Turn the card'));
        turn.addEventListener('click', (event) => {
            event.stopPropagation();
            card.classList.toggle('evo-face-bottom');
        });
        frame.append(turn);
        this.zoom.replaceChildren(frame);
        this.zoom.hidden = false;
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
        this.bga.states.register('Development', new Development(this, bga));
        this.bga.states.register('Feeding', new Feeding(this, bga));
        this.bga.states.register('AttackResponse', new AttackResponse(this, bga));
        this.bga.states.register('ShareFood', new ShareFood(this, bga));
    }
    setup(gamedatas) {
        this.board = fromSnapshot(gamedatas);
        this.cardTypes = gamedatas.cardTypes ?? {};
        this.meId = this.bga.players.isCurrentPlayerSpectator() ? null : this.bga.players.getCurrentPlayerId();
        this.seats = this.seatOrder(gamedatas);
        this.panels = new PanelView(this.bga, this.seats.map((p) => p.id));
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', '<div id="evo-table"></div>');
        const table = document.getElementById('evo-table');
        const art = new CardArt(this.bga.images.getImgUrl(), gamedatas.cardArtLocale ?? 'en');
        // BGA zooms the game area on a narrow screen: the table reads sizes without the zoom.
        setLogicalRectReader((el) => this.bga.gameui.getBoundingClientRectIgnoreZoom(el));
        const motion = new Motion(() => this.bga.gameui.bgaAnimationsActive());
        this.flights = new CardFlights(table, art, motion, this.meId);
        this.tokens = new TokenFlights(table, art, motion);
        this.deaths = new DeathFlights(table, art, motion);
        this.dealing = new DealFlights(table, art, motion, this.meId);
        this.dice = new DiceTray(motion, () => table.querySelector('.evo-center'));
        this.view = new TableView(table, art, motion, {
            onCardClick: (cardId) => this.input.onCardClick?.(cardId),
            onAnimalClick: (animalId) => this.input.onAnimalClick?.(animalId),
            onTraitClick: (cardId) => this.input.onTraitClick?.(cardId),
        });
        this.render();
        this.setupNotifications();
    }
    // @see docs/spec/11-frontend.md
    seatOrder(gamedatas) {
        const order = gamedatas.playerorder.map(Number);
        const start = this.meId === null ? -1 : order.indexOf(this.meId);
        const rotated = start < 0 ? order : [...order.slice(start + 1), ...order.slice(0, start + 1)];
        return rotated.map((id) => {
            const p = gamedatas.players[id];
            return { id, name: p.name, color: p.color };
        });
    }
    setInput(selection, input) {
        this.selection = selection;
        this.input = input;
        // Only the selection changed: the board is the same, so no layout work.
        this.render(false);
    }
    clearInput() {
        this.setInput(NO_SELECTION, {});
    }
    send(action, args, onRefused) {
        this.clearInput();
        this.bga.statusBar.removeActionButtons();
        this.bga.actions.performAction(action, args).catch(() => onRefused());
    }
    hand() {
        return this.board.hand;
    }
    foodBank() {
        return this.board.foodBank;
    }
    isAnimalFed(animalId) {
        const a = this.board.animals.find((x) => x.id === animalId);
        return a !== undefined && isFed(a);
    }
    cardInfo(cardId) {
        const card = this.board.hand.find((c) => c.id === cardId);
        return card ? this.cardTypes[card.type] : undefined;
    }
    setupNotifications() {
        this.bga.notifications.setupPromiseNotifications({});
    }
    // Used by the wrapper at the end of this file.
    dealingSettled() {
        return this.dealing.settled();
    }
    async notif_turnStarted(args) {
        this.dispatch({ type: 'turnStarted', turnNo: args.turn_no, firstPlayerId: Number(args.first_player_id), restingCardIds: (args.resting_card_ids ?? []).map(Number) });
    }
    async notif_playerPassed(args) {
        this.dispatch({ type: 'playerPassed', playerId: Number(args.player_id) });
    }
    async notif_foodBankRolled(args) {
        await this.dice.show(args.dice, args.bonus);
        const fill = this.tokens.prepareFill();
        this.dispatch({ type: 'foodBankRolled', size: args.size });
        await fill.run();
    }
    async notif_animalPlayed(args) {
        const playerId = Number(args.player_id);
        const animalId = Number(args.animal_id);
        const flight = this.flights.prepare({ kind: 'animal', playerId, cardId: animalId });
        this.dispatch({ type: 'animalPlayed', playerId, animalId, position: Number(args.position) });
        await flight.run();
    }
    async notif_traitPlayed(args) {
        const flight = this.flights.prepare({
            kind: 'trait', playerId: Number(args.player_id), cardId: Number(args.card_id), cardType: args.card_type, face: args.face,
        });
        this.dispatchTraitPlayed(args);
        await flight.run();
    }
    dispatchTraitPlayed(args) {
        this.dispatch({
            type: 'traitPlayed',
            playerId: Number(args.player_id),
            animalId: Number(args.animal_id),
            foodNeed: args.food_need,
            trait: { cardId: Number(args.card_id), cardType: args.card_type, traitId: args.trait_id, face: args.face, used: false, resting: false, fat: false },
        });
    }
    async notif_pairTraitPlayed(args) {
        const flight = this.flights.prepare({
            kind: 'link', playerId: Number(args.player_id), cardId: Number(args.card_id), cardType: args.card_type, face: args.face,
        });
        this.dispatchPairTraitPlayed(args);
        await flight.run();
    }
    dispatchPairTraitPlayed(args) {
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
        const animalId = Number(args.animal_id);
        const flight = this.tokens.prepare(animalId, { kind: args.red ? 'bank' : 'supply' });
        this.dispatch({
            type: 'foodShared',
            animalId,
            red: Boolean(args.red),
            toFat: Boolean(args.to_fat),
            foodBank: Number(args.food_bank),
        });
        await flight.run();
    }
    async notif_foodDestroyed(args) {
        const flight = this.tokens.prepareDestroy(Number(args.card_id));
        this.dispatch({
            type: 'foodDestroyed',
            foodBank: Number(args.food_bank),
            animalId: Number(args.animal_id),
            cardId: Number(args.card_id),
        });
        await flight.run();
    }
    async notif_traitsRecovered(args) {
        this.dispatch({ type: 'traitsRecovered', cardIds: (args.card_ids ?? []).map(Number) });
    }
    async notif_tokenStolen(args) {
        const pirateId = Number(args.pirate_id);
        const victimId = Number(args.victim_id);
        const flight = this.tokens.prepare(pirateId, { kind: 'animal', animalId: victimId, token: args.red ? 'red' : 'blue' });
        this.dispatch({
            type: 'tokenStolen',
            pirateId,
            cardId: Number(args.card_id),
            victimId,
            red: Boolean(args.red),
            outcome: String(args.outcome),
        });
        await flight.run();
    }
    async notif_animalHibernated(args) {
        this.dispatch({ type: 'animalHibernated', animalId: Number(args.animal_id), cardId: Number(args.card_id) });
    }
    async notif_foodTaken(args) {
        const animalId = Number(args.animal_id);
        const flight = this.tokens.prepare(animalId, { kind: 'bank' });
        this.dispatch({ type: 'foodTaken', animalId, foodBank: args.food_bank, toFat: Boolean(args.to_fat) });
        await flight.run();
    }
    async notif_fatUsed(args) {
        this.dispatch({ type: 'fatUsed', animalId: Number(args.animal_id), count: Number(args.count) });
    }
    async notif_attackStarted(args) {
        this.dispatch({ type: 'attackStarted', attackerId: Number(args.attacker_id), targetId: Number(args.target_id) });
        // The arrow grows from the attacker to the target.
        await this.view.attackArrowSettled();
    }
    // The state AttackResponse calls this, so the arrow is also there after a page reload.
    showAttack(attackerId, targetId) {
        this.dispatch({ type: 'attackShown', attackerId, targetId });
    }
    async notif_defenseUsed(args) {
        // The arrow has been seen for a while before the defense is shown.
        await this.view.holdAttackArrow();
        // Running rolls a die. The die shows over the defending animal, green if it escaped.
        if (Number(args.roll) > 0) {
            const animal = document.querySelector(`#evo-table .evo-animal[data-animal-id="${Number(args.animal_id)}"]`);
            await this.dice.show([Number(args.roll)], 0, animal, args.result === 'escaped' ? 'good' : 'bad');
        }
        const flight = this.tokens.prepare(Number(args.attacker_id), { kind: 'supply' });
        // Tail Loss: the dropped trait card (it may be the Tail Loss card itself) flies to the discard pile.
        const dropped = Number(args.dropped_card_id);
        const drop = dropped > 0 ? this.deaths.prepareDrop(Number(args.player_id), dropped) : { run: () => Promise.resolve() };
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
            result: String(args.result),
            newTargetId: Number(args.new_target_id),
        });
        // The arrow swings to a new target, or fades. The dropped card leaves, then the attacker gets its food.
        await Promise.all([drop.run(), this.view.attackArrowSettled()]);
        await flight.run();
    }
    async notif_animalEaten(args) {
        // The arrow has been seen for a while before the animal is eaten.
        await this.view.holdAttackArrow();
        const victimId = Number(args.victim_id);
        const flight = this.tokens.prepare(Number(args.attacker_id), { kind: 'supply' });
        const death = this.deaths.prepare([{ ownerId: Number(args.victim_owner_id), animalId: victimId, linkCardIds: this.linkCardsOf(victimId) }]);
        this.dispatch({
            type: 'animalEaten',
            attackerId: Number(args.attacker_id),
            victimId,
            victimOwnerId: Number(args.victim_owner_id),
            blueGained: args.blue_gained,
            fatGained: args.fat_gained ?? 0,
        });
        // The victim's cards leave (the arrow fades at the same time), then the attacker gets its food.
        await Promise.all([death.run(), this.view.attackArrowSettled()]);
        await flight.run();
    }
    async notif_attackerPoisoned(args) {
        this.dispatch({ type: 'attackerPoisoned', animalId: Number(args.animal_id) });
    }
    async notif_scavengerFed(args) {
        const animalId = Number(args.animal_id);
        const flight = this.tokens.prepare(animalId, { kind: 'supply' });
        this.dispatch({ type: 'scavengerFed', animalId, toFat: Boolean(args.to_fat) });
        await flight.run();
    }
    // The extinction: every animal that dies at the end of the feeding phase, as one action. All the cards
    // leave at the same time and the rows close up together. The server sends it without a log text.
    async notif_animalsDied(args) {
        const animals = args.animals.map((a) => ({ ownerId: Number(a.owner_id), animalId: Number(a.animal_id) }));
        const death = this.deaths.prepare(animals.map((a) => ({ ...a, linkCardIds: this.linkCardsOf(a.animalId) })));
        this.dispatch({ type: 'animalsDied', animals });
        await death.run();
    }
    linkCardsOf(animalId) {
        return this.board.links.filter((l) => l.animalA === animalId || l.animalB === animalId).map((l) => l.cardId);
    }
    // The deal returns at once, so the deals of all players start at the same time (slice 15).
    // The server sends it without a log text, so BGA adds no minimum duration.
    async notif_cardsDealt(args) {
        const playerId = Number(args.player_id);
        const deal = this.dealing.prepare(playerId);
        this.dispatch({
            type: 'cardsDealt',
            playerId,
            handCount: args.hand_count,
            deckCount: args.deck_count,
            cards: args._private?.cards ?? [],
        });
        this.dealing.start(deal, Number(args.deck_count), Number(args.hand_count));
    }
    async notif_lastTurnStarted(_args) {
        this.dispatch({ type: 'lastTurnStarted' });
    }
    dispatch(event) {
        this.board = applyEvent(this.board, event);
        this.render();
    }
    render(layout = true) {
        this.view.sync({ board: this.board, seats: this.seats, meId: this.meId, selection: this.selection }, layout);
        this.panels.render(this.board);
    }
}
// Every notification except the deal first waits until the dealing flights are over, so the screen never
// runs ahead of them (slice 15). The methods stay on the prototype, where BGA looks for `notif_` methods.
{
    const methods = Game.prototype;
    for (const name of Object.getOwnPropertyNames(Game.prototype)) {
        if (name.startsWith('notif_') && name !== 'notif_cardsDealt') {
            const original = methods[name];
            methods[name] = async function (...args) {
                await this.dealingSettled();
                return original.apply(this, args);
            };
        }
    }
}

export { Game };
