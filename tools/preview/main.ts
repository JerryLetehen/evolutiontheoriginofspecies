import { applyEvent, BoardEvent, BoardState } from '../../src/ts/core/BoardView';
import { CardArt } from '../../src/ts/ui/CardArt';
import { CardFlights } from '../../src/ts/ui/CardFlights';
import { DealFlights } from '../../src/ts/ui/DealFlights';
import { DeathFlights } from '../../src/ts/ui/DeathFlights';
import { DiceTray } from '../../src/ts/ui/DiceTray';
import { TokenFlights } from '../../src/ts/ui/TokenFlights';
import { Motion } from '../../src/ts/ui/Motion';
import { NO_SELECTION, PlayerInfo } from '../../src/ts/ui/TableTypes';
import { TableView } from '../../src/ts/ui/TableView';

// Static preview of the table with sample data. No BGA. Build: `npm run build:preview`, open tools/preview/index.html.
(window as unknown as { _: (s: string) => string })._ = (s) => s;

const trait = (cardId: number, cardType: string, traitId: string, face: FaceId = 'top', fat = false, used = false): TraitSnapshot =>
    ({ cardId, cardType, traitId, face, used, fat });

const seats: PlayerInfo[] = [
    { id: 2, name: 'Bea', color: '0000ff' },
    { id: 3, name: 'Cid', color: '00aa00' },
    { id: 1, name: 'Me', color: 'ff0000' },
];

const board: BoardState = {
    turnNo: 3,
    firstPlayerId: 1,
    foodBank: 7,
    passed: [],
    lastTurn: false,
    animals: [
        { id: 1, ownerId: 1, position: 1, red: 1, blue: 0, foodNeed: 1, fedByTrait: false, traits: [] },
        { id: 2, ownerId: 1, position: 2, red: 1, blue: 1, foodNeed: 3, fedByTrait: false, traits: [
            trait(10, 'hibernation_ability__carnivorous', 'carnivorous', 'bottom'),
            trait(11, 'camouflage__fat_tissue', 'camouflage'),
        ] },
        { id: 3, ownerId: 1, position: 3, red: 0, blue: 0, foodNeed: 2, fedByTrait: false, traits: [
            trait(12, 'grazing__fat_tissue', 'fat_tissue', 'bottom', true),
        ] },
        { id: 4, ownerId: 2, position: 1, red: 0, blue: 0, foodNeed: 2, fedByTrait: false, traits: [
            trait(13, 'swimming', 'swimming'),
        ] },
        { id: 5, ownerId: 2, position: 2, red: 1, blue: 0, foodNeed: 1, fedByTrait: false, traits: [] },
        { id: 6, ownerId: 3, position: 1, red: 0, blue: 0, foodNeed: 1, fedByTrait: false, traits: [] },
        { id: 7, ownerId: 3, position: 2, red: 1, blue: 0, foodNeed: 2, fedByTrait: false, traits: [
            trait(14, 'running', 'running'),
        ] },
    ],
    poisoned: [],
    links: [
        { cardId: 20, cardType: 'cooperation__fat_tissue', traitId: 'cooperation', face: 'top', animalA: 1, animalB: 2, directed: false },
    ],
    deckCount: 40,
    handCounts: { 1: 4, 2: 4, 3: 4 },
    discardCounts: { 1: 0, 2: 1, 3: 0 },
    hand: [
        { id: 30, type: 'scavenger' }, { id: 31, type: 'tail_loss' },
        { id: 32, type: 'piracy' }, { id: 33, type: 'mimicry' },
    ],
    attack: null,
};

const ME = 1;
const root = document.getElementById('evo-table') as HTMLElement;
const art = new CardArt('../../img/', 'en');
const motion = new Motion(() => true);
const flights = new CardFlights(root, art, motion, ME);
const tokens = new TokenFlights(root, art, motion);
const deaths = new DeathFlights(root, art, motion);
const dealing = new DealFlights(root, art, motion, ME);
const dice = new DiceTray(motion, () => root.querySelector<HTMLElement>('.evo-center'));
const noop = () => undefined;
const view = new TableView(root, art, motion, { onCardClick: noop, onAnimalClick: noop, onTraitClick: noop });

let current = board;
const render = (): void => view.sync({ board: current, seats, meId: ME, selection: NO_SELECTION });
const dispatch = (event: BoardEvent): void => { current = applyEvent(current, event); render(); };
const linkCardsOf = (id: number): number[] =>
    current.links.filter((l) => l.animalA === id || l.animalB === id).map((l) => l.cardId);
let nextId = 100;

// Each demo does what the matching notif_ method in Game.ts does.
const demos: Record<string, () => Promise<void>> = {
    'Play animal': async () => {
        const card = current.hand[0];
        if (!card) { return; }
        const flight = flights.prepare({ kind: 'animal', playerId: ME, cardId: card.id });
        dispatch({ type: 'animalPlayed', playerId: ME, animalId: card.id, position: 4 });
        await flight.run();
    },
    'Play trait': async () => {
        const card = current.hand[0];
        if (!card) { return; }
        const flight = flights.prepare({ kind: 'trait', playerId: ME, cardId: card.id, cardType: card.type, face: 'top' });
        dispatch({ type: 'traitPlayed', playerId: ME, animalId: 1, foodNeed: 1, trait: trait(card.id, card.type, card.type, 'top') });
        await flight.run();
    },
    'Take food': async () => {
        const flight = tokens.prepare(3, { kind: 'bank' });
        dispatch({ type: 'foodTaken', animalId: 3, foodBank: Math.max(0, current.foodBank - 1), toFat: false });
        await flight.run();
    },
    'Roll food bank': async () => {
        await dice.show([3, 4], 0);
        const fill = tokens.prepareFill();
        dispatch({ type: 'foodBankRolled', size: 9 });
        await fill.run();
    },
    'Attack': async () => {
        dispatch({ type: 'attackStarted', attackerId: 2, targetId: 4 });
        await view.attackArrowSettled();
    },
    'Eat animal': async () => {
        dispatch({ type: 'attackStarted', attackerId: 2, targetId: 4 });
        await view.attackArrowSettled();
        await view.holdAttackArrow();
        const flight = tokens.prepare(2, { kind: 'supply' });
        const death = deaths.prepare([{ ownerId: 2, animalId: 4, linkCardIds: linkCardsOf(4) }]);
        dispatch({ type: 'animalEaten', attackerId: 2, victimId: 4, victimOwnerId: 2, blueGained: 1, fatGained: 0 });
        await Promise.all([death.run(), view.attackArrowSettled()]);
        await flight.run();
    },
    'Extinction': async () => {
        const dying = current.animals.filter((a) => a.red + a.blue < a.foodNeed && !a.traits.some((t) => t.fat));
        const animals = dying.map((a) => ({ ownerId: a.ownerId, animalId: a.id }));
        const death = deaths.prepare(animals.map((a) => ({ ...a, linkCardIds: linkCardsOf(a.animalId) })));
        dispatch({ type: 'animalsDied', animals });
        await death.run();
    },
    'Deal': async () => {
        const id = nextId++;
        const deal = dealing.prepare(ME);
        dispatch({ type: 'cardsDealt', playerId: ME, handCount: current.hand.length + 1, deckCount: current.deckCount - 1,
            cards: [...current.hand, { id, type: 'running' }] });
        dealing.start(deal, current.deckCount - 1, current.hand.length + 1);
    },
    'Reset': async () => { current = board; render(); },
};

const bar = document.createElement('div');
bar.style.cssText = 'position:fixed;top:4px;left:50%;transform:translateX(-50%);z-index:10000;display:flex;gap:4px;flex-wrap:wrap;background:#fffc;padding:4px;border-radius:6px';
for (const [name, run] of Object.entries(demos)) {
    const b = document.createElement('button');
    b.textContent = name;
    b.addEventListener('click', () => { void run(); });
    bar.append(b);
}
document.body.append(bar);
render();
const auto = new URLSearchParams(location.search).get('demo');
if (auto && demos[auto]) { void demos[auto](); }
