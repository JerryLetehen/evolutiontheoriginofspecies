import { applyEvent, BoardEvent, BoardState, fromSnapshot } from './core/BoardView';
import { AttackResponse } from './States/AttackResponse';
import { Development } from './States/Development';
import { Feeding } from './States/Feeding';
import { NO_SELECTION, PlayerInfo, Selection, TableView } from './ui/TableView';

export class Game {
    public bga: EvolutionBga;

    private board!: BoardState;
    private view!: TableView;
    private seats: PlayerInfo[] = [];
    private meId: number | null = null;
    private selection: Selection = NO_SELECTION;

    private readonly development: Development;
    private readonly feeding: Feeding;

    constructor(bga: EvolutionBga) {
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
    setup(gamedatas: EvolutionTheOriginofSpeciesGamedatas): void {
        this.board = fromSnapshot(gamedatas);
        this.meId = this.bga.players.isCurrentPlayerSpectator() ? null : this.bga.players.getCurrentPlayerId();
        this.seats = this.seatOrder(gamedatas);

        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', '<div id="evo-table"></div>');
        this.view = new TableView(document.getElementById('evo-table') as HTMLElement, {
            onCardClick: (cardId) => this.development.onCardClick(cardId),
            onAnimalClick: (animalId) => this.feeding.onAnimalClick(animalId),
        });
        this.render();

        this.setupNotifications();
    }

    /** Opponents first, in turn order after me. Me last, at the bottom (docs/spec/11-frontend.md). */
    private seatOrder(gamedatas: EvolutionTheOriginofSpeciesGamedatas): PlayerInfo[] {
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

    setSelection(selection: Selection): void {
        this.selection = selection;
        this.render();
    }

    clearSelection(): void {
        this.setSelection(NO_SELECTION);
    }

    hand(): HandCard[] {
        return this.board.hand;
    }

    ///////////////////////////////////////////////////
    //// Notifications. Each notif_<name> matches a bga->notify->all('<name>') call on the server.

    private setupNotifications(): void {
        this.bga.notifications.setupPromiseNotifications({
            // logger: console.log,
        });
    }

    async notif_turnStarted(args: TurnStartedArgs): Promise<void> {
        this.dispatch({ type: 'turnStarted', turnNo: args.turn_no, firstPlayerId: Number(args.first_player_id) });
    }

    async notif_playerPassed(args: PlayerPassedArgs): Promise<void> {
        this.dispatch({ type: 'playerPassed', playerId: Number(args.player_id) });
    }

    async notif_foodBankRolled(args: FoodBankRolledArgs): Promise<void> {
        this.dispatch({ type: 'foodBankRolled', size: args.size });
    }

    async notif_animalPlayed(args: AnimalPlayedArgs): Promise<void> {
        this.dispatch({ type: 'animalPlayed', playerId: Number(args.player_id), animalId: Number(args.animal_id) });
    }

    async notif_foodTaken(args: FoodTakenArgs): Promise<void> {
        this.dispatch({ type: 'foodTaken', animalId: Number(args.animal_id), foodBank: args.food_bank });
    }

    async notif_animalDied(args: AnimalDiedArgs): Promise<void> {
        this.dispatch({ type: 'animalDied', ownerId: Number(args.player_id), animalId: Number(args.animal_id) });
    }

    async notif_cardsDealt(args: CardsDealtArgs): Promise<void> {
        this.dispatch({
            type: 'cardsDealt',
            playerId: Number(args.player_id),
            handCount: args.hand_count,
            deckCount: args.deck_count,
            cards: args._private?.cards ?? [],
        });
    }

    async notif_lastTurnStarted(_args: LastTurnStartedArgs): Promise<void> {
        this.dispatch({ type: 'lastTurnStarted' });
    }

    ///////////////////////////////////////////////////

    private dispatch(event: BoardEvent): void {
        this.board = applyEvent(this.board, event);
        this.render();
    }

    private render(): void {
        this.view.render({ board: this.board, seats: this.seats, meId: this.meId, selection: this.selection });
    }
}
