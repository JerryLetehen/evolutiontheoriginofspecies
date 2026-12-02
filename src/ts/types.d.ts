/*
 * Types shared by the client. Keep them in step with the PHP side:
 *   - getAllDatas()  in modules/php/Game.php          -> Gamedatas
 *   - BoardSnapshot  in modules/php/Application/Snapshot/BoardSnapshot.php
 *   - notifications  in modules/php/Infrastructure/Subscribers/NotificationSubscriber.php
 *   - state args     in modules/php/States/*.php (getArgs)
 */

interface EvolutionTheOriginofSpeciesPlayer extends Player {
}

type FaceId = 'top' | 'bottom';

interface TraitSnapshot {
    cardId: number;
    cardType: string;
    traitId: string;
    face: FaceId;
    used: boolean;
    /** Fat Tissue only: holds a fat token. */
    fat: boolean;
}

interface AnimalSnapshot {
    id: number;
    ownerId: number;
    position: number;
    red: number;
    blue: number;
    foodNeed: number;
    /** FED by a used trait this turn (Hibernation), whatever its tokens. */
    fedByTrait: boolean;
    traits: TraitSnapshot[];
}

/** A pairwise trait between two animals. For Symbiosis, animalA is the symbiont. */
interface LinkSnapshot {
    cardId: number;
    cardType: string;
    traitId: string;
    face: FaceId;
    animalA: number;
    animalB: number;
    /** Symbiosis: an arrow from animalA to animalB. */
    directed: boolean;
}

interface BoardSnapshot {
    turnNo: number;
    firstPlayerId: number;
    foodBank: number;
    passed: number[];
    lastTurn: boolean;
    animals: AnimalSnapshot[];
    poisoned: number[];
    links: LinkSnapshot[];
}

interface HandCard {
    id: number;
    type: string;
}

/** Static card data from the server catalog. null trait = that side is empty. */
interface CardTypeInfo {
    top: string | null;
    bottom: string | null;
    topPlayable: boolean;
    bottomPlayable: boolean;
    /** Directed pairwise trait (Symbiosis): the first animal picked is the symbiont. */
    topDirected?: boolean;
    bottomDirected?: boolean;
}

interface EvolutionTheOriginofSpeciesGamedatas extends Gamedatas<EvolutionTheOriginofSpeciesPlayer> {
    board: BoardSnapshot;
    hand: HandCard[];
    handCounts: { [playerId: number]: number };
    discardCounts: { [playerId: number]: number };
    deckCount: number;
    cardTypes: { [cardType: string]: CardTypeInfo };
    /** Language folder of the card art, img/cards/<locale>/. */
    cardArtLocale?: string;
}

type EvolutionBga = Bga<EvolutionTheOriginofSpeciesPlayer, EvolutionTheOriginofSpeciesGamedatas>;

/*
 * State args (getArgs on the server side).
 */
interface DevelopmentArgs {
    /** The player has no animals and must play a card before passing. */
    mustPlay: boolean;
    /** Only for the active player: card id => face => animal ids it may go on. */
    _private?: {
        traitTargets: { [cardId: number]: { [face: string]: number[] } };
        /** card id => face => first animal id (the symbiont for Symbiosis) => second animal ids */
        pairTargets: { [cardId: number]: { [face: string]: { [animalId: number]: number[] } } };
    };
}

/**
 * ShareFood: order = pick which pairwise trait runs first (traitIds),
 * animal = pick which animal gets the red token through Communication (animalIds).
 */
interface ShareFoodArgs {
    kind: 'order' | 'animal';
    fromAnimalId: number;
    animalIds: number[];
    traitIds: string[];
}

interface FeedingArgs {
    animalIds: number[];
    /** attacker id => target ids */
    attacks: { [attackerId: number]: number[] };
    /** animal id => most fat tokens it may use now */
    fat: { [animalId: number]: number };
    canPass: boolean;
    /** Free actions. Grazing and Hibernation: animal ids. Piracy: pirate id => victim ids. */
    grazing: number[];
    piracy: { [pirateId: number]: number[] };
    hibernation: number[];
}

/** One defense the defender can use now (AttackResponse). */
interface DefenseArgs {
    traitId: string;
    /** The defense trait card on the attacked animal. */
    cardId: number;
    /** none: just use it. animal: pick an animal id. trait: pick a trait card id of the attacked animal. */
    kind: 'none' | 'animal' | 'trait';
    choices: number[];
}

interface AttackResponseArgs {
    attackerId: number;
    targetId: number;
    defenses: DefenseArgs[];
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
    /** 1 = leftmost. Animals from there on moved one place right. */
    position: number;
}

interface TraitPlayedArgs extends PlayerArgs {
    animal_id: number;
    card_id: number;
    card_type: string;
    trait_id: string;
    face: FaceId;
    food_need: number;
}

interface PairTraitPlayedArgs extends PlayerArgs {
    card_id: number;
    card_type: string;
    trait_id: string;
    face: FaceId;
    animal_a: number;
    animal_b: number;
    directed: boolean;
}

interface FoodSharedArgs extends PlayerArgs {
    animal_id: number;
    from_animal_id: number;
    link_card_id: number;
    trait_id: string;
    /** A red token from the food bank (Communication), else blue (Cooperation). */
    red: boolean;
    to_fat: boolean;
    food_bank: number;
}

interface FoodDestroyedArgs extends PlayerArgs {
    animal_id: number;
    card_id: number;
    food_bank: number;
}

interface TokenStolenArgs extends PlayerArgs {
    pirate_id: number;
    card_id: number;
    victim_id: number;
    /** The victim lost a red token, else a blue one. */
    red: boolean;
    /** What the pirate did with its blue token. */
    outcome: 'food' | 'fat' | 'lost';
}

interface AnimalHibernatedArgs extends PlayerArgs {
    animal_id: number;
    card_id: number;
}

interface FoodTakenArgs extends PlayerArgs {
    animal_id: number;
    food_bank: number;
    /** The animal was FED, so the token became fat. */
    to_fat: boolean;
}

interface FatUsedArgs extends PlayerArgs {
    animal_id: number;
    count: number;
    auto: boolean;
}

interface ScavengerFedArgs extends PlayerArgs {
    animal_id: number;
    to_fat: boolean;
}

interface AnimalEatenArgs extends PlayerArgs {
    attacker_id: number;
    victim_id: number;
    victim_owner_id: number;
    blue_gained: number;
    fat_gained: number;
    blue_lost: number;
}

interface AttackStartedArgs extends PlayerArgs {
    attacker_id: number;
    target_id: number;
    target_owner_id: number;
}

interface DefenseUsedArgs extends PlayerArgs {
    trait_id: string;
    result: 'escaped' | 'failed' | 'redirected' | 'trait_dropped';
    roll: number;
    card_id: number;
    /** The defense card stays on the animal, turned (used this turn). */
    card_used: boolean;
    animal_id: number;
    food_need: number;
    new_target_id: number;
    /** 0 if none. */
    dropped_card_id: number;
    attacker_id: number;
    blue_gained: number;
    fat_gained: number;
    blue_lost: number;
}

interface AnimalIdArgs extends PlayerArgs {
    animal_id: number;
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
