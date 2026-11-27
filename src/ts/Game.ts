import { applyEvent, BoardEvent, BoardState, fromSnapshot } from './core/BoardView';
import { AttackResponse } from './States/AttackResponse';
import { Development } from './States/Development';
import { Feeding } from './States/Feeding';
import { StatusPanel } from './ui/StatusPanel';

export class Game {
    public bga: EvolutionBga;

    private board!: BoardState;
    private panel!: StatusPanel;
    private handCounts: { [playerId: number]: number } = {};
    private deckCount = 0;
    private myHandSize = 0;
    private playerNames: { [playerId: number]: string } = {};

    constructor(bga: EvolutionBga) {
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
    setup(gamedatas: EvolutionTheOriginofSpeciesGamedatas): void {
        this.board = fromSnapshot(gamedatas.board);
        this.handCounts = gamedatas.handCounts;
        this.deckCount = gamedatas.deckCount;
        this.myHandSize = gamedatas.hand.length;
        this.playerNames = {};
        Object.values(gamedatas.players).forEach((player) => {
            this.playerNames[Number(player.id)] = player.name;
        });

        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', '<div id="evo-status"></div>');
        this.panel = new StatusPanel(document.getElementById('evo-status') as HTMLElement);
        this.render();

        this.setupNotifications();
    }

    ///////////////////////////////////////////////////
    //// Notifications. Each notif_<name> matches a bga->notify->all('<name>') call on the server.

    private setupNotifications(): void {
        this.bga.notifications.setupPromiseNotifications({
            // logger: console.log,
        });
    }

    async notif_turnStarted(args: TurnStartedArgs): Promise<void> {
        this.dispatch({ type: 'turnStarted', turnNo: args.turn_no, firstPlayerId: args.first_player_id });
    }

    async notif_playerPassed(args: PlayerPassedArgs): Promise<void> {
        this.dispatch({ type: 'playerPassed', playerId: Number(args.player_id) });
    }

    async notif_foodBankRolled(args: FoodBankRolledArgs): Promise<void> {
        this.dispatch({ type: 'foodBankRolled', size: args.size });
    }

    ///////////////////////////////////////////////////

    private dispatch(event: BoardEvent): void {
        this.board = applyEvent(this.board, event);
        this.render();
    }

    private render(): void {
        this.panel.render({
            board: this.board,
            playerNames: this.playerNames,
            handCounts: this.handCounts,
            deckCount: this.deckCount,
            myHandSize: this.myHandSize,
        });
    }
}
