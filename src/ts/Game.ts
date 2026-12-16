import { applyEvent, BoardEvent, BoardState, fromSnapshot, isFed } from './core/BoardView';
import { AttackResponse } from './States/AttackResponse';
import { Development } from './States/Development';
import { Feeding } from './States/Feeding';
import { ShareFood } from './States/ShareFood';
import { CardArt } from './ui/CardArt';
import { CardFlights } from './ui/CardFlights';
import { DealFlights } from './ui/DealFlights';
import { DeathFlights } from './ui/DeathFlights';
import { DiceTray } from './ui/DiceTray';
import { Motion } from './ui/Motion';
import { setLogicalRectReader } from './ui/Rects';
import { TokenFlights } from './ui/TokenFlights';
import { PanelView } from './ui/PanelView';
import { NO_SELECTION, PlayerInfo, Selection } from './ui/TableTypes';
import { TableView } from './ui/TableView';

interface StateInput {
    onCardClick?(cardId: number): void;
    onAnimalClick?(animalId: number): void;
    onTraitClick?(cardId: number): void;
}

export class Game {
    public bga: EvolutionBga;

    private board!: BoardState;
    private view!: TableView;
    private panels!: PanelView;
    private flights!: CardFlights;
    private dice!: DiceTray;
    private tokens!: TokenFlights;
    private deaths!: DeathFlights;
    private dealing!: DealFlights;
    private cardTypes: { [cardType: string]: CardTypeInfo } = {};
    private seats: PlayerInfo[] = [];
    private meId: number | null = null;
    private selection: Selection = NO_SELECTION;
    private input: StateInput = {};

    constructor(bga: EvolutionBga) {
        this.bga = bga;

        this.bga.states.register('Development', new Development(this, bga));
        this.bga.states.register('Feeding', new Feeding(this, bga));
        this.bga.states.register('AttackResponse', new AttackResponse(this, bga));
        this.bga.states.register('ShareFood', new ShareFood(this, bga));
    }

    setup(gamedatas: EvolutionTheOriginofSpeciesGamedatas): void {
        this.board = fromSnapshot(gamedatas);
        this.cardTypes = gamedatas.cardTypes ?? {};
        this.meId = this.bga.players.isCurrentPlayerSpectator() ? null : this.bga.players.getCurrentPlayerId();
        this.seats = this.seatOrder(gamedatas);

        this.panels = new PanelView(this.bga, this.seats.map((p) => p.id));
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', '<div id="evo-table"></div>');
        const table = document.getElementById('evo-table') as HTMLElement;
        const art = new CardArt(this.bga.images.getImgUrl(), gamedatas.cardArtLocale ?? 'en');
        // BGA zooms the game area on a narrow screen: the table reads sizes without the zoom.
        setLogicalRectReader((el) => this.bga.gameui.getBoundingClientRectIgnoreZoom(el));
        const motion = new Motion(() => this.bga.gameui.bgaAnimationsActive());
        this.flights = new CardFlights(table, art, motion, this.meId);
        this.tokens = new TokenFlights(table, art, motion);
        this.deaths = new DeathFlights(table, art, motion);
        this.dealing = new DealFlights(table, art, motion, this.meId);
        this.dice = new DiceTray(motion, () => table.querySelector<HTMLElement>('.evo-center'));
        this.view = new TableView(
            table,
            art,
            motion,
            {
                onCardClick: (cardId) => this.input.onCardClick?.(cardId),
                onAnimalClick: (animalId) => this.input.onAnimalClick?.(animalId),
                onTraitClick: (cardId) => this.input.onTraitClick?.(cardId),
            },
        );
        this.render();

        this.setupNotifications();
    }

    // @see docs/spec/11-frontend.md
    private seatOrder(gamedatas: EvolutionTheOriginofSpeciesGamedatas): PlayerInfo[] {
        const order = gamedatas.playerorder.map(Number);
        const start = this.meId === null ? -1 : order.indexOf(this.meId);
        const rotated = start < 0 ? order : [...order.slice(start + 1), ...order.slice(0, start + 1)];
        return rotated.map((id) => {
            const p = gamedatas.players[id];
            return { id, name: p.name, color: p.color };
        });
    }

    setInput(selection: Selection, input: StateInput): void {
        this.selection = selection;
        this.input = input;
        // Only the selection changed: the board is the same, so no layout work.
        this.render(false);
    }

    clearInput(): void {
        this.setInput(NO_SELECTION, {});
    }

    send(action: string, args: Record<string, unknown>, onRefused: () => void): void {
        this.clearInput();
        this.bga.statusBar.removeActionButtons();
        this.bga.actions.performAction(action, args).catch(() => onRefused());
    }

    hand(): HandCard[] {
        return this.board.hand;
    }

    foodBank(): number {
        return this.board.foodBank;
    }

    isAnimalFed(animalId: number): boolean {
        const a = this.board.animals.find((x) => x.id === animalId);
        return a !== undefined && isFed(a);
    }

    cardInfo(cardId: number): CardTypeInfo | undefined {
        const card = this.board.hand.find((c) => c.id === cardId);
        return card ? this.cardTypes[card.type] : undefined;
    }

    private setupNotifications(): void {
        this.bga.notifications.setupPromiseNotifications({
        });
    }

    // Used by the wrapper at the end of this file.
    dealingSettled(): Promise<void> {
        return this.dealing.settled();
    }

    async notif_turnStarted(args: TurnStartedArgs): Promise<void> {
        this.dispatch({ type: 'turnStarted', turnNo: args.turn_no, firstPlayerId: Number(args.first_player_id), restingCardIds: (args.resting_card_ids ?? []).map(Number) });
    }

    async notif_playerPassed(args: PlayerPassedArgs): Promise<void> {
        this.dispatch({ type: 'playerPassed', playerId: Number(args.player_id) });
    }

    async notif_foodBankRolled(args: FoodBankRolledArgs): Promise<void> {
        await this.dice.show(args.dice, args.bonus);
        const fill = this.tokens.prepareFill();
        this.dispatch({ type: 'foodBankRolled', size: args.size });
        await fill.run();
    }

    async notif_animalPlayed(args: AnimalPlayedArgs): Promise<void> {
        const playerId = Number(args.player_id);
        const animalId = Number(args.animal_id);
        const flight = this.flights.prepare({ kind: 'animal', playerId, cardId: animalId });
        this.dispatch({ type: 'animalPlayed', playerId, animalId, position: Number(args.position) });
        await flight.run();
    }

    async notif_traitPlayed(args: TraitPlayedArgs): Promise<void> {
        const flight = this.flights.prepare({
            kind: 'trait', playerId: Number(args.player_id), cardId: Number(args.card_id), cardType: args.card_type, face: args.face,
        });
        this.dispatchTraitPlayed(args);
        await flight.run();
    }

    private dispatchTraitPlayed(args: TraitPlayedArgs): void {
        this.dispatch({
            type: 'traitPlayed',
            playerId: Number(args.player_id),
            animalId: Number(args.animal_id),
            foodNeed: args.food_need,
            trait: { cardId: Number(args.card_id), cardType: args.card_type, traitId: args.trait_id, face: args.face, used: false, resting: false, fat: false },
        });
    }

    async notif_pairTraitPlayed(args: PairTraitPlayedArgs): Promise<void> {
        const flight = this.flights.prepare({
            kind: 'link', playerId: Number(args.player_id), cardId: Number(args.card_id), cardType: args.card_type, face: args.face,
        });
        this.dispatchPairTraitPlayed(args);
        await flight.run();
    }

    private dispatchPairTraitPlayed(args: PairTraitPlayedArgs): void {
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

    async notif_foodDestroyed(args: FoodDestroyedArgs): Promise<void> {
        const flight = this.tokens.prepareDestroy(Number(args.card_id));
        this.dispatch({
            type: 'foodDestroyed',
            foodBank: Number(args.food_bank),
            animalId: Number(args.animal_id),
            cardId: Number(args.card_id),
        });
        await flight.run();
    }

    async notif_traitsRecovered(args: TraitsRecoveredArgs): Promise<void> {
        this.dispatch({ type: 'traitsRecovered', cardIds: (args.card_ids ?? []).map(Number) });
    }

    async notif_tokenStolen(args: TokenStolenArgs): Promise<void> {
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

    async notif_animalHibernated(args: AnimalHibernatedArgs): Promise<void> {
        this.dispatch({ type: 'animalHibernated', animalId: Number(args.animal_id), cardId: Number(args.card_id) });
    }

    async notif_foodTaken(args: FoodTakenArgs): Promise<void> {
        const animalId = Number(args.animal_id);
        const flight = this.tokens.prepare(animalId, { kind: 'bank' });
        this.dispatch({ type: 'foodTaken', animalId, foodBank: args.food_bank, toFat: Boolean(args.to_fat) });
        await flight.run();
    }

    async notif_fatUsed(args: FatUsedArgs): Promise<void> {
        this.dispatch({ type: 'fatUsed', animalId: Number(args.animal_id), count: Number(args.count) });
    }

    async notif_attackStarted(args: AttackStartedArgs): Promise<void> {
        this.dispatch({ type: 'attackStarted', attackerId: Number(args.attacker_id), targetId: Number(args.target_id) });
        // The arrow grows from the attacker to the target.
        await this.view.attackArrowSettled();
    }

    // The state AttackResponse calls this, so the arrow is also there after a page reload.
    showAttack(attackerId: number, targetId: number): void {
        this.dispatch({ type: 'attackShown', attackerId, targetId });
    }

    async notif_defenseUsed(args: DefenseUsedArgs): Promise<void> {
        // The arrow has been seen for a while before the defense is shown.
        await this.view.holdAttackArrow();
        // Running rolls a die. The die shows over the defending animal, green if it escaped.
        if (Number(args.roll) > 0) {
            const animal = document.querySelector<HTMLElement>(`#evo-table .evo-animal[data-animal-id="${Number(args.animal_id)}"]`);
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

    async notif_animalEaten(args: AnimalEatenArgs): Promise<void> {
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

    async notif_attackerPoisoned(args: AnimalIdArgs): Promise<void> {
        this.dispatch({ type: 'attackerPoisoned', animalId: Number(args.animal_id) });
    }

    async notif_scavengerFed(args: ScavengerFedArgs): Promise<void> {
        const animalId = Number(args.animal_id);
        const flight = this.tokens.prepare(animalId, { kind: 'supply' });
        this.dispatch({ type: 'scavengerFed', animalId, toFat: Boolean(args.to_fat) });
        await flight.run();
    }

    // The extinction: every animal that dies at the end of the feeding phase, as one action. All the cards
    // leave at the same time and the rows close up together. The server sends it without a log text.
    async notif_animalsDied(args: AnimalsDiedArgs): Promise<void> {
        const animals = args.animals.map((a) => ({ ownerId: Number(a.owner_id), animalId: Number(a.animal_id) }));
        const death = this.deaths.prepare(animals.map((a) => ({ ...a, linkCardIds: this.linkCardsOf(a.animalId) })));
        this.dispatch({ type: 'animalsDied', animals });
        await death.run();
    }

    private linkCardsOf(animalId: number): number[] {
        return this.board.links.filter((l) => l.animalA === animalId || l.animalB === animalId).map((l) => l.cardId);
    }

    // The deal returns at once, so the deals of all players start at the same time (slice 15).
    // The server sends it without a log text, so BGA adds no minimum duration.
    async notif_cardsDealt(args: CardsDealtArgs): Promise<void> {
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

    async notif_lastTurnStarted(_args: LastTurnStartedArgs): Promise<void> {
        this.dispatch({ type: 'lastTurnStarted' });
    }

    private dispatch(event: BoardEvent): void {
        this.board = applyEvent(this.board, event);
        this.render();
    }

    private render(layout = true): void {
        this.view.sync({ board: this.board, seats: this.seats, meId: this.meId, selection: this.selection }, layout);
        this.panels.render(this.board);
    }
}

// Every notification except the deal first waits until the dealing flights are over, so the screen never
// runs ahead of them (slice 15). The methods stay on the prototype, where BGA looks for `notif_` methods.
{
    const methods = Game.prototype as unknown as Record<string, (this: Game, ...args: unknown[]) => unknown>;
    for (const name of Object.getOwnPropertyNames(Game.prototype)) {
        if (name.startsWith('notif_') && name !== 'notif_cardsDealt') {
            const original = methods[name];
            methods[name] = async function (this: Game, ...args: unknown[]): Promise<unknown> {
                await this.dealingSettled();
                return original.apply(this, args);
            };
        }
    }
}
