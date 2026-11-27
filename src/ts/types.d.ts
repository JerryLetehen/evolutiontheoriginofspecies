/*
 * Types shared by the client. Keep them in step with the PHP side:
 *   - getAllDatas()  in modules/php/Game.php          -> Gamedatas
 *   - BoardSnapshot  in modules/php/Application/Snapshot/BoardSnapshot.php
 *   - notifications  in modules/php/Infrastructure/Subscribers/NotificationSubscriber.php
 *   - state args     in modules/php/States/*.php (getArgs)
 */

interface EvolutionTheOriginofSpeciesPlayer extends Player {
}

interface AnimalSnapshot {
    id: number;
    ownerId: number;
    position: number;
    red: number;
    blue: number;
    foodNeed: number;
}

interface BoardSnapshot {
    turnNo: number;
    firstPlayerId: number;
    foodBank: number;
    passed: number[];
    lastTurn: boolean;
    animals: AnimalSnapshot[];
}

interface HandCard {
    id: number;
    type: string;
}

interface EvolutionTheOriginofSpeciesGamedatas extends Gamedatas<EvolutionTheOriginofSpeciesPlayer> {
    board: BoardSnapshot;
    hand: HandCard[];
    handCounts: { [playerId: number]: number };
    discardCounts: { [playerId: number]: number };
    deckCount: number;
}

type EvolutionBga = Bga<EvolutionTheOriginofSpeciesPlayer, EvolutionTheOriginofSpeciesGamedatas>;

/*
 * State args (getArgs on the server side).
 */
interface DevelopmentArgs {
    /** The player has no animals and must play a card before passing. */
    mustPlay: boolean;
}

interface FeedingArgs {
    animalIds: number[];
}

/*
 * Notification arguments (bga->notify->all on the server side).
 */
interface PlayerArgs {
    player_id: number;
    player_name: string;
}

interface TurnStartedArgs extends PlayerArgs {
    turn_no: number;
    first_player_id: number;
}

interface PlayerPassedArgs extends PlayerArgs {
    phase: string;
    auto: boolean;
}

interface FoodBankRolledArgs {
    dice: number[];
    bonus: number;
    size: number;
}

interface AnimalPlayedArgs extends PlayerArgs {
    animal_id: number;
}

interface FoodTakenArgs extends PlayerArgs {
    animal_id: number;
    food_bank: number;
}

interface AnimalDiedArgs extends PlayerArgs {
    animal_id: number;
    reason: string;
}

interface CardsDealtArgs extends PlayerArgs {
    count: number;
    hand_count: number;
    deck_count: number;
    /** Only present for the player who drew. */
    _private?: { cards: HandCard[] };
}

interface LastTurnStartedArgs {
    turn_no: number;
}
