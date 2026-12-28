import { applyEvent, BoardEvent, BoardState, TraitState } from '../../src/ts/core/BoardView';
import { CardArt } from '../../src/ts/ui/CardArt';
import { CardFlights } from '../../src/ts/ui/CardFlights';
import { DealFlights } from '../../src/ts/ui/DealFlights';
import { DeathFlights } from '../../src/ts/ui/DeathFlights';
import { DiceTray } from '../../src/ts/ui/DiceTray';
import { Motion } from '../../src/ts/ui/Motion';
import { TokenFlights } from '../../src/ts/ui/TokenFlights';
import { NO_SELECTION } from '../../src/ts/ui/TableTypes';
import { TableView } from '../../src/ts/ui/TableView';
import { parseScenario, Scenario } from './Scenario';

// Static preview of the table. No BGA. The board comes from a YAML file (default: tools/preview/scenario.yaml).
// Pick another file with ?scenario=<path from the project root>, or with `tools/preview-run --scenario <path>`.
// Run: `tools/preview-run`.
(window as unknown as { _: (s: string) => string })._ = (s) => s;

declare const jsyaml: { load(text: string): unknown };

const params = new URLSearchParams(location.search);

async function loadScenario(): Promise<Scenario> {
    const path = params.get('scenario');
    const url = path === null ? 'scenario.yaml' : `/${path.replace(/^\/+/, '')}`;
    const response = await fetch(`${url}${url.includes('?') ? '&' : '?'}t=${Date.now()}`);
    if (!response.ok) {
        throw new Error(`cannot read ${url} (${response.status})`);
    }
    return parseScenario(jsyaml.load(await response.text()));
}

function showError(error: unknown): void {
    const box = document.createElement('pre');
    box.style.cssText = 'margin:16px;padding:12px;background:#fdd;border:2px solid #c00;white-space:pre-wrap';
    box.textContent = error instanceof Error ? error.message : String(error);
    document.body.prepend(box);
}

function start({ meId, seats, board }: Scenario): void {
    const ME = meId ?? seats[seats.length - 1].id;
    const root = document.getElementById('evo-table') as HTMLElement;
    const art = new CardArt('../../img/', 'en');
    const motion = new Motion(() => true);
    const flights = new CardFlights(root, art, motion, meId);
    const tokens = new TokenFlights(root, art, motion);
    const deaths = new DeathFlights(root, art, motion);
    const dealing = new DealFlights(root, art, motion, meId);
    const dice = new DiceTray(motion, () => root.querySelector<HTMLElement>('.evo-center'));
    const noop = () => undefined;
    const view = new TableView(root, art, motion, { onCardClick: noop, onAnimalClick: noop, onTraitClick: noop });

    let current = board;
    const render = (): void => view.sync({ board: current, seats, meId, selection: NO_SELECTION });
    const dispatch = (event: BoardEvent): void => { current = applyEvent(current, event); render(); };
    const linkCardsOf = (id: number): number[] =>
        current.links.filter((l) => l.animalA === id || l.animalB === id).map((l) => l.cardId);
    let nextId = 9000;

    // The demos pick their animals from the board: my first animal, the first animal with Carnivorous
    // (or my first), and the first animal of another player.
    const mine = () => current.animals.filter((a) => a.ownerId === ME);
    const attacker = () => current.animals.find((a) => a.traits.some((t) => t.traitId === 'carnivorous')) ?? mine()[0];
    const victim = () => current.animals.find((a) => a.ownerId !== attacker()?.ownerId);
    const bankSource = () => ({ kind: 'bank' as const });

    // Each demo does what the matching notif_ method in Game.ts does.
    const demos: Record<string, () => Promise<void>> = {
        'Play animal': async () => {
            const card = current.hand[0];
            if (!card) { return; }
            const flight = flights.prepare({ kind: 'animal', playerId: ME, cardId: card.id });
            dispatch({ type: 'animalPlayed', playerId: ME, animalId: card.id, position: mine().length + 1 });
            await flight.run();
        },
        'Play trait': async () => {
            const card = current.hand[0];
            const target = mine()[0];
            if (!card || !target) { return; }
            const flight = flights.prepare({ kind: 'trait', playerId: ME, cardId: card.id, cardType: card.type, face: 'top' });
            const trait: TraitState = { cardId: card.id, cardType: card.type, traitId: card.type, face: 'top', used: false, resting: false, fat: false };
            dispatch({ type: 'traitPlayed', playerId: ME, animalId: target.id, foodNeed: target.foodNeed, trait });
            await flight.run();
        },
        'Take food': async () => {
            const target = mine()[0];
            if (!target) { return; }
            const flight = tokens.prepare(target.id, bankSource());
            dispatch({ type: 'foodTaken', animalId: target.id, foodBank: Math.max(0, current.foodBank - 1), toFat: false });
            await flight.run();
        },
        'Roll food bank': async () => {
            await dice.show([3, 4], 0);
            const fill = tokens.prepareFill();
            dispatch({ type: 'foodBankRolled', size: current.foodBank + 2 });
            await fill.run();
        },
        'Attack': async () => {
            const a = attacker();
            const v = victim();
            if (!a || !v) { return; }
            dispatch({ type: 'attackStarted', attackerId: a.id, targetId: v.id });
            await view.attackArrowSettled();
        },
        'Eat animal': async () => {
            const a = attacker();
            const v = victim();
            if (!a || !v) { return; }
            dispatch({ type: 'attackStarted', attackerId: a.id, targetId: v.id });
            await view.attackArrowSettled();
            await view.holdAttackArrow();
            const flight = tokens.prepare(a.id, { kind: 'supply' });
            const death = deaths.prepare([{ ownerId: v.ownerId, animalId: v.id, linkCardIds: linkCardsOf(v.id) }]);
            dispatch({ type: 'animalEaten', attackerId: a.id, victimId: v.id, victimOwnerId: v.ownerId, blueGained: 1, fatGained: 0 });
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
            const deal = dealing.prepare(ME);
            const handCount = current.hand.length + 1;
            dispatch({ type: 'cardsDealt', playerId: ME, handCount, deckCount: current.deckCount - 1,
                cards: [...current.hand, { id: nextId++, type: 'running' }] });
            dealing.start(deal, current.deckCount - 1, handCount);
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

    const auto = params.get('demo');
    if (auto && demos[auto]) { void demos[auto](); }
}

loadScenario().then(start).catch(showError);
