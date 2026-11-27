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
        animals: data.board.animals.map((a) => ({ ...a })),
        deckCount: data.deckCount,
        handCounts: { ...data.handCounts },
        discardCounts: { ...data.discardCounts },
        hand: data.hand.map((c) => ({ ...c })),
    };
}
function isFed(animal) {
    return animal.red + animal.blue >= animal.foodNeed;
}
function animalsOf(state, playerId) {
    return state.animals
        .filter((a) => a.ownerId === playerId)
        .sort((a, b) => a.position - b.position);
}
function applyEvent(state, event) {
    switch (event.type) {
        case 'turnStarted':
            // The draw phase of the previous turn removed all food tokens.
            return {
                ...state,
                turnNo: event.turnNo,
                firstPlayerId: event.firstPlayerId,
                foodBank: 0,
                passed: [],
                animals: state.animals.map((a) => ({ ...a, red: 0, blue: 0 })),
            };
        case 'playerPassed':
            return state.passed.includes(event.playerId)
                ? state
                : { ...state, passed: [...state.passed, event.playerId] };
        case 'foodBankRolled':
            // The bank is filled when the feeding phase opens, so the pass flags start again.
            return { ...state, foodBank: event.size, passed: [] };
        case 'animalPlayed': {
            const own = animalsOf(state, event.playerId);
            const position = own.length === 0 ? 1 : Math.max(...own.map((a) => a.position)) + 1;
            return {
                ...state,
                animals: [...state.animals, { id: event.animalId, ownerId: event.playerId, position, red: 0, blue: 0, foodNeed: 1 }],
                handCounts: { ...state.handCounts, [event.playerId]: Math.max(0, (state.handCounts[event.playerId] ?? 0) - 1) },
                hand: state.hand.filter((c) => c.id !== event.animalId),
            };
        }
        case 'foodTaken':
            return {
                ...state,
                foodBank: event.foodBank,
                animals: state.animals.map((a) => (a.id === event.animalId ? { ...a, red: a.red + 1 } : a)),
            };
        case 'animalDied':
            return {
                ...state,
                animals: state.animals.filter((a) => a.id !== event.animalId),
                discardCounts: { ...state.discardCounts, [event.ownerId]: (state.discardCounts[event.ownerId] ?? 0) + 1 },
            };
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
 * Slice 0 state: the only move is one pass-like action. The status bar title comes from the PHP
 * state description. Later slices replace this with real state classes (play card, feeding, ...).
 */
class PassOnlyState {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }
    onEnteringState(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) {
            return;
        }
        this.bga.statusBar.addActionButton(this.label(), () => this.bga.actions.performAction(this.action()));
    }
}

/** PHP state: AttackResponse. Stub: the defender can only decline. */
class AttackResponse extends PassOnlyState {
    action() {
        return 'actDecline';
    }
    label() {
        return _('Use no defense');
    }
}

/**
 * PHP state: Development. Click a card in your hand, then choose how to play it.
 * Slice 1 has one choice: as an animal.
 */
class Development {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
        this.active = false;
        this.mustPlay = false;
        this.selectedCardId = null;
    }
    onEnteringState(args, isCurrentPlayerActive) {
        this.active = isCurrentPlayerActive;
        this.mustPlay = Boolean(args.mustPlay);
        this.selectedCardId = null;
        if (!this.active) {
            return;
        }
        this.showButtons();
    }
    onLeavingState() {
        this.active = false;
        this.selectedCardId = null;
        this.game.clearSelection();
    }
    onCardClick(cardId) {
        if (!this.active) {
            return;
        }
        this.selectedCardId = this.selectedCardId === cardId ? null : cardId;
        this.showButtons();
    }
    showButtons() {
        this.game.setSelection({ cards: true, selectedCardId: this.selectedCardId, animalIds: [] });
        this.bga.statusBar.removeActionButtons();
        const cardId = this.selectedCardId;
        if (cardId !== null) {
            this.bga.statusBar.addActionButton(_('Play as animal'), () => this.bga.actions.performAction('actPlayAnimal', { cardId }));
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCardClick(cardId), { color: 'secondary' });
        }
        if (this.mustPlay) {
            // No Pass button: a player with no animals must play a card first (open-questions.md, item 38).
            if (cardId === null) {
                this.bga.statusBar.setTitle(_('You have no animals: choose a card to play'));
            }
            return;
        }
        this.bga.statusBar.addActionButton(_('Pass'), () => this.bga.actions.performAction('actPass'), {
            color: 'alert',
            confirm: this.game.hand().length > 0 ? _('Pass and play no more cards this turn?') : undefined,
        });
    }
}

/** PHP state: Feeding. Tap one of your highlighted animals to give it a red token. */
class Feeding {
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
        this.animalIds = [];
    }
    onEnteringState(args, isCurrentPlayerActive) {
        this.animalIds = isCurrentPlayerActive ? args.animalIds.map(Number) : [];
        if (!isCurrentPlayerActive) {
            return;
        }
        this.game.setSelection({ cards: false, selectedCardId: null, animalIds: this.animalIds });
        if (this.animalIds.length === 0) {
            // Not expected in slice 1 (the server passes players without moves), but never leave a player stuck.
            this.bga.statusBar.addActionButton(_('Pass'), () => this.bga.actions.performAction('actPass'));
        }
    }
    onLeavingState() {
        this.animalIds = [];
        this.game.clearSelection();
    }
    onAnimalClick(animalId) {
        if (!this.animalIds.includes(animalId)) {
            return;
        }
        this.bga.actions.performAction('actTakeFood', { animalId });
    }
}

const NO_SELECTION = { cards: false, selectedCardId: null, animalIds: [] };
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
 * Draws the whole table into one root element. Phone first (docs/spec/11-frontend.md):
 * rows wrap, every target is a tap target, and nothing needs hover.
 * One click listener on the root reads data attributes, so re-rendering never loses handlers.
 */
class TableView {
    constructor(root, handlers) {
        this.root = root;
        this.root.addEventListener('click', (event) => {
            const target = event.target;
            const card = target.closest('[data-card-id]');
            if (card && card.classList.contains('evo-selectable')) {
                handlers.onCardClick(Number(card.dataset.cardId));
                return;
            }
            const animal = target.closest('[data-animal-id]');
            if (animal && animal.classList.contains('evo-selectable')) {
                handlers.onAnimalClick(Number(animal.dataset.animalId));
            }
        });
    }
    render(input) {
        const { board } = input;
        this.root.innerHTML = `
            ${this.info(board)}
            <div class="evo-players">
                ${input.seats.map((p) => this.player(input, p)).join('')}
            </div>
            ${input.meId === null ? '' : this.hand(input)}
        `;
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
        const passed = board.passed.includes(p.id) ? `<span class="evo-passed">${_('Passed')}</span>` : '';
        const first = board.firstPlayerId === p.id ? `<span class="evo-first">${_('First player')}</span>` : '';
        const me = input.meId === p.id ? ' evo-me' : '';
        const body = animals.length === 0
            ? `<div class="evo-empty">${_('No animals')}</div>`
            : animals.map((a) => this.animal(a, input.selection)).join('');
        return `
            <div class="evo-player${me}" data-player-id="${p.id}">
                <div class="evo-player-head" style="border-color: #${safeColor(p.color)}">
                    <b style="color: #${safeColor(p.color)}">${escapeHtml(p.name)}</b>
                    <span>${_('Hand')} ${board.handCounts[p.id] ?? 0}</span>
                    <span>${_('Discard')} ${board.discardCounts[p.id] ?? 0}</span>
                    ${first}${passed}
                </div>
                <div class="evo-animals">${body}</div>
            </div>`;
    }
    animal(a, selection) {
        const classes = ['evo-animal'];
        if (isFed(a)) {
            classes.push('evo-fed');
        }
        if (selection.animalIds.includes(a.id)) {
            classes.push('evo-selectable');
        }
        const tokens = [
            ...Array(a.red).fill('<span class="evo-token evo-token-red" aria-hidden="true"></span>'),
            ...Array(a.blue).fill('<span class="evo-token evo-token-blue" aria-hidden="true"></span>'),
        ].join('');
        const label = `${a.red + a.blue}/${a.foodNeed}`;
        return `
            <div class="${classes.join(' ')}" data-animal-id="${a.id}" role="button"
                 aria-label="${_('Animal')} ${label}">
                <div class="evo-tokens">${tokens}</div>
                <div class="evo-food-label">${label}</div>
            </div>`;
    }
    hand(input) {
        const { hand } = input.board;
        const cards = hand.length === 0
            ? `<div class="evo-empty">${_('No cards')}</div>`
            : hand.map((c) => {
                const classes = ['evo-card', `evo-card-${c.type}`];
                if (input.selection.cards) {
                    classes.push('evo-selectable');
                }
                if (input.selection.selectedCardId === c.id) {
                    classes.push('evo-selected');
                }
                return `<div class="${classes.join(' ')}" data-card-id="${c.id}" role="button">
                            <span class="evo-card-label">${_('Blank card')}</span>
                        </div>`;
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
        this.seats = [];
        this.meId = null;
        this.selection = NO_SELECTION;
        this.bga = bga;
        // One state class per PHP state that needs client code. The name is the PHP class name.
        this.development = new Development(this, bga);
        this.feeding = new Feeding(this, bga);
        this.bga.states.register('Development', this.development);
        this.bga.states.register('Feeding', this.feeding);
        this.bga.states.register('AttackResponse', new AttackResponse(this, bga));
        // Uncomment to log every state change in the browser console. Remove before production.
        // this.bga.states.logger = console.log;
    }
    /**
     * Builds the interface from the server snapshot (getAllDatas in Game.php).
     * Called at game start and after every page refresh.
     */
    setup(gamedatas) {
        this.board = fromSnapshot(gamedatas);
        this.meId = this.bga.players.isCurrentPlayerSpectator() ? null : this.bga.players.getCurrentPlayerId();
        this.seats = this.seatOrder(gamedatas);
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', '<div id="evo-table"></div>');
        this.view = new TableView(document.getElementById('evo-table'), {
            onCardClick: (cardId) => this.development.onCardClick(cardId),
            onAnimalClick: (animalId) => this.feeding.onAnimalClick(animalId),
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
    setSelection(selection) {
        this.selection = selection;
        this.render();
    }
    clearSelection() {
        this.setSelection(NO_SELECTION);
    }
    hand() {
        return this.board.hand;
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
        this.dispatch({ type: 'animalPlayed', playerId: Number(args.player_id), animalId: Number(args.animal_id) });
    }
    async notif_foodTaken(args) {
        this.dispatch({ type: 'foodTaken', animalId: Number(args.animal_id), foodBank: args.food_bank });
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
    }
}

export { Game };
