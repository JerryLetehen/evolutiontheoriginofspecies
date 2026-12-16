interface EvolutionTheOriginofSpeciesPlayer extends Player {
}

type FaceId = 'top' | 'bottom';

interface TraitSnapshot {
    cardId: number;
    cardType: string;
    traitId: string;
    face: FaceId;
    used: boolean;
    resting: boolean;
    fat: boolean;
}

interface AnimalSnapshot {
    id: number;
    ownerId: number;
    position: number;
    red: number;
    blue: number;
    foodNeed: number;
    fedByTrait: boolean;
    traits: TraitSnapshot[];
}

interface LinkSnapshot {
    cardId: number;
    cardType: string;
    traitId: string;
    face: FaceId;
    animalA: number;
    animalB: number;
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

interface CardTypeInfo {
    top: string | null;
    bottom: string | null;
    topPlayable: boolean;
    bottomPlayable: boolean;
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
    cardArtLocale?: string;
}

type EvolutionBga = Bga<EvolutionTheOriginofSpeciesPlayer, EvolutionTheOriginofSpeciesGamedatas>;

interface DevelopmentArgs {
    mustPlay: boolean;
    _private?: {
        traitTargets: { [cardId: number]: { [face: string]: number[] } };
        pairTargets: { [cardId: number]: { [face: string]: { [animalId: number]: number[] } } };
    };
}

// One pairwise link that can fire now, in one direction (docs/spec/open-questions.md item 48).
interface ShareMoveArgs {
    linkId: number;
    traitId: string;
    fromAnimalId: number;
    toAnimalId: number;
}

interface ShareFoodArgs {
    moves: ShareMoveArgs[];
}

interface FeedingArgs {
    animalIds: number[];
    attacks: { [attackerId: number]: number[] };
    fat: { [animalId: number]: number };
    turnClosed: boolean;
    canEndTurn: boolean;
    grazing: number[];
    piracy: { [pirateId: number]: number[] };
    hibernation: number[];
}

interface DefenseArgs {
    traitId: string;
    cardId: number;
    kind: 'none' | 'animal' | 'trait';
    choices: number[];
}

interface AttackResponseArgs {
    attackerId: number;
    targetId: number;
    defenses: DefenseArgs[];
}

interface PlayerArgs {
    player_id: number;
    player_name: string;
}

interface TurnStartedArgs extends PlayerArgs {
    turn_no: number;
    first_player_id: number;
    resting_card_ids: number[];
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
    red: boolean;
    to_fat: boolean;
    food_bank: number;
}

interface FoodDestroyedArgs extends PlayerArgs {
    animal_id: number;
    card_id: number;
    food_bank: number;
}

interface TraitsRecoveredArgs extends PlayerArgs {
    card_ids: number[];
}

interface TokenStolenArgs extends PlayerArgs {
    pirate_id: number;
    card_id: number;
    victim_id: number;
    red: boolean;
    outcome: 'food' | 'fat' | 'lost';
}

interface AnimalHibernatedArgs extends PlayerArgs {
    animal_id: number;
    card_id: number;
}

interface FoodTakenArgs extends PlayerArgs {
    animal_id: number;
    food_bank: number;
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
    card_used: boolean;
    animal_id: number;
    food_need: number;
    new_target_id: number;
    dropped_card_id: number;
    attacker_id: number;
    blue_gained: number;
    fat_gained: number;
    blue_lost: number;
}

interface AnimalIdArgs extends PlayerArgs {
    animal_id: number;
}

interface AnimalsDiedArgs {
    animals: Array<{ owner_id: number; animal_id: number; reason: string }>;
}

interface CardsDealtArgs extends PlayerArgs {
    count: number;
    hand_count: number;
    deck_count: number;
    _private?: { cards: HandCard[] };
}

interface LastTurnStartedArgs {
    turn_no: number;
}
