/*
 * Types shared by the client. Keep them in step with the PHP side:
 *   - getAllDatas()  in modules/php/Game.php          -> Gamedatas
 *   - BoardSnapshot  in modules/php/Application/Snapshot/BoardSnapshot.php
 *   - notifications  in modules/php/Infrastructure/Subscribers/NotificationSubscriber.php
 */

interface EvolutionTheOriginofSpeciesPlayer extends Player {
}

interface BoardSnapshot {
    turnNo: number;
    firstPlayerId: number;
    foodBank: number;
    passed: number[];
}

interface HandCard {
    id: number;
    type: string;
}

interface EvolutionTheOriginofSpeciesGamedatas extends Gamedatas<EvolutionTheOriginofSpeciesPlayer> {
    board: BoardSnapshot;
    hand: HandCard[];
    handCounts: { [playerId: number]: number };
    deckCount: number;
}

type EvolutionBga = Bga<EvolutionTheOriginofSpeciesPlayer, EvolutionTheOriginofSpeciesGamedatas>;

/*
 * Notification arguments (bga->notify->all on the server side).
 */
interface TurnStartedArgs {
    turn_no: number;
    first_player_id: number;
    player_id: number;
    player_name: string;
}

interface PlayerPassedArgs {
    player_id: number;
    player_name: string;
    phase: string;
}

interface FoodBankRolledArgs {
    dice: number[];
    bonus: number;
    size: number;
}
