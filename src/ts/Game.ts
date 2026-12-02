import { applyEvent, BoardEvent, BoardState, fromSnapshot, isFed } from './core/BoardView';
import { AttackResponse } from './States/AttackResponse';
import { Development } from './States/Development';
import { Feeding } from './States/Feeding';
import { ShareFood } from './States/ShareFood';
import { CardArt } from './ui/CardArt';
import { PanelView } from './ui/PanelView';
import { NO_SELECTION, PlayerInfo, Selection, TableView } from './ui/TableView';

/** Click handlers of the state that is waiting for input. */
interface StateInput {
    onCardClick?(cardId: number): void;
    onAnimalClick?(animalId: number): void;
    onSlotClick?(position: number): void;
    onTraitClick?(cardId: number): void;
}

export class Game {
    public bga: EvolutionBga;

    private board!: BoardState;
    private view!: TableView;
    private panels!: PanelView;
    private cardTypes: { [cardType: string]: CardTypeInfo } = {};
    private seats: PlayerInfo[] = [];
    private meId: number | null = null;
    private selection: Selection = NO_SELECTION;
    private input: StateInput = {};

    constructor(bga: EvolutionBga) {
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
    setup(gamedatas: EvolutionTheOriginofSpeciesGamedatas): void {
        this.board = fromSnapshot(gamedatas);
        this.cardTypes = gamedatas.cardTypes ?? {};
        this.meId = this.bga.players.isCurrentPlayerSpectator() ? null : this.bga.players.getCurrentPlayerId();
        this.seats = this.seatOrder(gamedatas);

        this.panels = new PanelView(this.bga, this.seats.map((p) => p.id));
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', '<div id="evo-table"></div>');
        this.view = new TableView(
            document.getElementById('evo-table') as HTMLElement,
            new CardArt(this.bga.images.getImgUrl(), gamedatas.cardArtLocale ?? 'en'),
            {
                onCardClick: (cardId) => this.input.onCardClick?.(cardId),
                onAnimalClick: (animalId) => this.input.onAnimalClick?.(animalId),
                onSlotClick: (position) => this.input.onSlotClick?.(position),
                onTraitClick: (cardId) => this.input.onTraitClick?.(cardId),
            },
        );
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

    setInput(selection: Selection, input: StateInput): void {
        this.selection = selection;
        this.input = input;
        this.render();
    }

    clearInput(): void {
        this.setInput(NO_SELECTION, {});
    }

    /**
     * Sends a move. Clears the highlights and buttons at once, so nothing stays clickable while the
     * server answers and its notifications redraw the table. If the server refuses the move,
     * onRefused runs so the state can show its choices again.
     */
    send(action: string, args: Record<string, unknown>, onRefused: () => void): void {
        this.clearInput();
        this.bga.statusBar.removeActionButtons();
        this.bga.actions.performAction(action, args).catch(() => onRefused());
    }

    hand(): HandCard[] {
        return this.board.hand;
    }

    /** Red tokens in the food bank now. */
    foodBank(): number {
        return this.board.foodBank;
    }

    /** How many animals I have. */
    myAnimalCount(): number {
        return this.meId === null ? 0 : this.board.animals.filter((a) => a.ownerId === this.meId).length;
    }

    /** Is the animal on the table FED right now? */
    isAnimalFed(animalId: number): boolean {
        const a = this.board.animals.find((x) => x.id === animalId);
        return a !== undefined && isFed(a);
    }

    /** Static data of the card in my hand with this id. */
    cardInfo(cardId: number): CardTypeInfo | undefined {
        const card = this.board.hand.find((c) => c.id === cardId);
        return card ? this.cardTypes[card.type] : undefined;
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
        this.dispatch({
            type: 'animalPlayed',
            playerId: Number(args.player_id),
            animalId: Number(args.animal_id),
            position: Number(args.position),
        });
    }

    async notif_traitPlayed(args: TraitPlayedArgs): Promise<void> {
        this.dispatch({
            type: 'traitPlayed',
            playerId: Number(args.player_id),
            animalId: Number(args.animal_id),
            foodNeed: args.food_need,
            trait: { cardId: Number(args.card_id), cardType: args.card_type, traitId: args.trait_id, face: args.face, used: false, fat: false },
        });
    }

    async notif_pairTraitPlayed(args: PairTraitPlayedArgs): Promise<void> {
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

    async notif_foodShared(args: FoodSharedArgs): Promise<void> {
        this.dispatch({
            type: 'foodShared',
            animalId: Number(args.animal_id),
            red: Boolean(args.red),
            toFat: Boolean(args.to_fat),
            foodBank: Number(args.food_bank),
        });
    }

    async notif_foodDestroyed(args: FoodDestroyedArgs): Promise<void> {
        this.dispatch({ type: 'foodDestroyed', foodBank: Number(args.food_bank) });
    }

    async notif_tokenStolen(args: TokenStolenArgs): Promise<void> {
        this.dispatch({
            type: 'tokenStolen',
            pirateId: Number(args.pirate_id),
            cardId: Number(args.card_id),
            victimId: Number(args.victim_id),
            red: Boolean(args.red),
            outcome: String(args.outcome),
        });
    }

    async notif_animalHibernated(args: AnimalHibernatedArgs): Promise<void> {
        this.dispatch({ type: 'animalHibernated', animalId: Number(args.animal_id), cardId: Number(args.card_id) });
    }

    async notif_foodTaken(args: FoodTakenArgs): Promise<void> {
        this.dispatch({ type: 'foodTaken', animalId: Number(args.animal_id), foodBank: args.food_bank, toFat: Boolean(args.to_fat) });
    }

    async notif_fatUsed(args: FatUsedArgs): Promise<void> {
        this.dispatch({ type: 'fatUsed', animalId: Number(args.animal_id), count: Number(args.count) });
    }

    async notif_attackStarted(args: AttackStartedArgs): Promise<void> {
        this.dispatch({ type: 'attackStarted', attackerId: Number(args.attacker_id) });
    }

    async notif_defenseUsed(args: DefenseUsedArgs): Promise<void> {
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

    async notif_animalEaten(args: AnimalEatenArgs): Promise<void> {
        this.dispatch({
            type: 'animalEaten',
            attackerId: Number(args.attacker_id),
            victimId: Number(args.victim_id),
            victimOwnerId: Number(args.victim_owner_id),
            blueGained: args.blue_gained,
            fatGained: args.fat_gained ?? 0,
        });
    }

    async notif_attackerPoisoned(args: AnimalIdArgs): Promise<void> {
        this.dispatch({ type: 'attackerPoisoned', animalId: Number(args.animal_id) });
    }

    async notif_scavengerFed(args: ScavengerFedArgs): Promise<void> {
        this.dispatch({ type: 'scavengerFed', animalId: Number(args.animal_id), toFat: Boolean(args.to_fat) });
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
        this.panels.render(this.board);
    }
}
