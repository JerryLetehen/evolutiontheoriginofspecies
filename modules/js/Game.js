/*
 * View model of the table, and the one place that changes it.
 * No BGA, no DOM here, so this file can be tested and reused on other platforms
 * (docs/spec/05-architecture.md, Portability).
 */
function fromSnapshot(snapshot) {
    return {
        turnNo: snapshot.turnNo,
        firstPlayerId: snapshot.firstPlayerId,
        foodBank: snapshot.foodBank,
        passed: [...snapshot.passed],
    };
}
function applyEvent(state, event) {
    switch (event.type) {
        case 'turnStarted':
            // A new turn opens the development phase. Leftover food is gone.
            return { ...state, turnNo: event.turnNo, firstPlayerId: event.firstPlayerId, foodBank: 0, passed: [] };
        case 'playerPassed':
            return state.passed.includes(event.playerId)
                ? state
                : { ...state, passed: [...state.passed, event.playerId] };
        case 'foodBankRolled':
            // The bank is filled when the feeding phase opens, so the pass flags start again.
            return { ...state, foodBank: event.size, passed: [] };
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

/** PHP state: Development. */
class Development extends PassOnlyState {
    action() {
        return 'actPass';
    }
    label() {
        return _('Pass');
    }
}

/** PHP state: Feeding. */
class Feeding extends PassOnlyState {
    action() {
        return 'actPass';
    }
    label() {
        return _('Pass');
    }
}

/** Player names are typed by users, so never put them into HTML unescaped. */
function escapeHtml(text) {
    return text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}
/** Slice 0 screen: turn, food bank, who passed, cards. Real board comes in slice 1. */
class StatusPanel {
    constructor(root) {
        this.root = root;
    }
    render(info) {
        const { board } = info;
        const name = (id) => escapeHtml(info.playerNames[id] ?? String(id));
        const passed = board.passed.map(name).join(', ') || '-';
        const first = name(board.firstPlayerId);
        const hands = Object.entries(info.handCounts)
            .map(([id, count]) => `${name(Number(id))}: ${count}`)
            .join(' | ');
        this.root.innerHTML = `
            <div class="evo-row"><span class="evo-label">${_('Turn')}</span> <span id="evo-turn">${board.turnNo}</span></div>
            <div class="evo-row"><span class="evo-label">${_('First player')}</span> ${first}</div>
            <div class="evo-row"><span class="evo-label">${_('Food bank')}</span> <span id="evo-food-bank">${board.foodBank}</span></div>
            <div class="evo-row"><span class="evo-label">${_('Passed')}</span> ${passed}</div>
            <div class="evo-row"><span class="evo-label">${_('Cards in hand')}</span> ${hands}</div>
            <div class="evo-row"><span class="evo-label">${_('Deck')}</span> ${info.deckCount}</div>
            <div class="evo-row"><span class="evo-label">${_('My hand')}</span> ${info.myHandSize}</div>
        `;
    }
}

class Game {
    constructor(bga) {
        this.handCounts = {};
        this.deckCount = 0;
        this.myHandSize = 0;
        this.playerNames = {};
        this.bga = bga;
        // One state class per PHP state that needs client code. The name is the PHP class name.
        this.bga.states.register('Development', new Development(this, bga));
        this.bga.states.register('Feeding', new Feeding(this, bga));
        this.bga.states.register('AttackResponse', new AttackResponse(this, bga));
        // Uncomment to log every state change in the browser console. Remove before production.
        // this.bga.states.logger = console.log;
    }
    /**
     * Builds the interface from the server snapshot (getAllDatas in Game.php).
     * Called at game start and after every page refresh.
     */
    setup(gamedatas) {
        this.board = fromSnapshot(gamedatas.board);
        this.handCounts = gamedatas.handCounts;
        this.deckCount = gamedatas.deckCount;
        this.myHandSize = gamedatas.hand.length;
        this.playerNames = {};
        Object.values(gamedatas.players).forEach((player) => {
            this.playerNames[Number(player.id)] = player.name;
        });
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', '<div id="evo-status"></div>');
        this.panel = new StatusPanel(document.getElementById('evo-status'));
        this.render();
        this.setupNotifications();
    }
    ///////////////////////////////////////////////////
    //// Notifications. Each notif_<name> matches a bga->notify->all('<name>') call on the server.
    setupNotifications() {
        this.bga.notifications.setupPromiseNotifications({
        // logger: console.log,
        });
    }
    async notif_turnStarted(args) {
        this.dispatch({ type: 'turnStarted', turnNo: args.turn_no, firstPlayerId: args.first_player_id });
    }
    async notif_playerPassed(args) {
        this.dispatch({ type: 'playerPassed', playerId: Number(args.player_id) });
    }
    async notif_foodBankRolled(args) {
        this.dispatch({ type: 'foodBankRolled', size: args.size });
    }
    ///////////////////////////////////////////////////
    dispatch(event) {
        this.board = applyEvent(this.board, event);
        this.render();
    }
    render() {
        this.panel.render({
            board: this.board,
            playerNames: this.playerNames,
            handCounts: this.handCounts,
            deckCount: this.deckCount,
            myHandSize: this.myHandSize,
        });
    }
}

export { Game };
