import { AnimalState, BoardState, LinkState, TraitState } from '../../src/ts/core/BoardView';
import { PlayerInfo } from '../../src/ts/ui/TableTypes';

// Turns the scenario YAML (tools/preview/scenario.yaml) into the same data the game screen gets.
// It does no rule work: what is written in the file is shown as written.

export interface Scenario {
    meId: number | null;
    seats: PlayerInfo[];
    board: BoardState;
}

type Raw = Record<string, unknown>;

const TRAIT_CARD_FIRST_ID = 10;
const LINK_CARD_FIRST_ID = 1000;
const HAND_CARD_FIRST_ID = 5000;

function fail(message: string): never {
    throw new Error(`scenario: ${message}`);
}

function obj(value: unknown, where: string): Raw {
    return typeof value === 'object' && value !== null && !Array.isArray(value) ? value as Raw : fail(`${where} must be a mapping`);
}

function list(value: unknown, where: string): unknown[] {
    return value === undefined || value === null ? [] : Array.isArray(value) ? value : fail(`${where} must be a list`);
}

function num(value: unknown, where: string, fallback?: number): number {
    if (value === undefined && fallback !== undefined) {
        return fallback;
    }
    return typeof value === 'number' && Number.isFinite(value) ? value : fail(`${where} must be a number`);
}

function str(value: unknown, where: string): string {
    return typeof value === 'string' && value !== '' ? value : fail(`${where} must be a text`);
}

function bool(value: unknown): boolean {
    return value === true;
}

function faceOf(value: string | undefined): FaceId {
    return value === 'bottom' ? 'bottom' : 'top';
}

// "card_id", "card_id:bottom", "card_id:bottom:fat". The trait id is the half of the card id that is played.
function parseTrait(text: unknown, cardId: number, where: string): TraitState {
    const [cardType, ...flags] = str(text, where).split(':');
    for (const flag of flags) {
        if (!['bottom', 'top', 'fat', 'used', 'resting'].includes(flag)) {
            fail(`${where}: unknown flag "${flag}"`);
        }
    }
    const face = flags.includes('bottom') ? 'bottom' : 'top';
    const halves = cardType.split('__');
    const traitId = face === 'bottom' ? (halves[1] ?? halves[0]) : halves[0];
    return { cardId, cardType, traitId, face, used: flags.includes('used'), resting: flags.includes('resting'), fat: flags.includes('fat') };
}

// The player at the bottom is last, the others follow in turn order (same as Game.seatOrder).
function seatOrder(players: PlayerInfo[], meId: number | null): PlayerInfo[] {
    const start = players.findIndex((p) => p.id === meId);
    return start < 0 ? players : [...players.slice(start + 1), ...players.slice(0, start + 1)];
}

export function parseScenario(input: unknown): Scenario {
    const root = obj(input, 'file');
    const meId = root.me === null || root.me === undefined ? null : num(root.me, 'me');

    const playerRows = list(root.players, 'players').map((p, i) => obj(p, `players[${i}]`));
    const players: PlayerInfo[] = playerRows.map((p, i) => ({
        id: num(p.id, `players[${i}].id`),
        name: str(p.name, `players[${i}].name`),
        color: str(String(p.color ?? ''), `players[${i}].color`),
    }));
    if (players.length < 2) {
        fail('players needs at least 2 players');
    }
    const ids = new Set(players.map((p) => p.id));
    const mustBePlayer = (id: number, where: string): number => ids.has(id) ? id : fail(`${where}: no player with id ${id}`);
    if (meId !== null) {
        mustBePlayer(meId, 'me');
    }

    let nextTraitCard = TRAIT_CARD_FIRST_ID;
    const rows = list(root.animals, 'animals').map((a, i) => obj(a, `animals[${i}]`));
    const poisoned: number[] = [];
    const perOwner = new Map<number, number>();
    const animals: AnimalState[] = rows.map((a, i) => {
        const where = `animals[${i}]`;
        const ownerId = mustBePlayer(num(a.owner, `${where}.owner`), `${where}.owner`);
        const position = (perOwner.get(ownerId) ?? 0) + 1;
        perOwner.set(ownerId, position);
        const id = num(a.id, `${where}.id`, i + 1);
        if (bool(a.poisoned)) {
            poisoned.push(id);
        }
        return {
            id,
            ownerId,
            position,
            red: num(a.red, `${where}.red`, 0),
            blue: num(a.blue, `${where}.blue`, 0),
            foodNeed: num(a.need, `${where}.need`, 1),
            fedByTrait: bool(a.fed_by_trait),
            traits: list(a.traits, `${where}.traits`).map((t, k) => parseTrait(t, nextTraitCard++, `${where}.traits[${k}]`)),
        };
    });
    const animalIds = new Set(animals.map((a) => a.id));
    if (animalIds.size !== animals.length) {
        fail('two animals have the same id');
    }
    const mustBeAnimal = (id: number, where: string): number => animalIds.has(id) ? id : fail(`${where}: no animal with id ${id}`);

    let nextLinkCard = LINK_CARD_FIRST_ID;
    const links: LinkState[] = list(root.links, 'links').map((raw, i) => {
        const l = obj(raw, `links[${i}]`);
        const between = list(l.between, `links[${i}].between`);
        if (between.length !== 2) {
            fail(`links[${i}].between needs two animal ids`);
        }
        const [parsed] = [parseTrait(l.card, nextLinkCard++, `links[${i}].card`)];
        const face = faceOf(l.face === undefined ? parsed.face : String(l.face));
        const halves = parsed.cardType.split('__');
        return {
            cardId: parsed.cardId,
            cardType: parsed.cardType,
            traitId: face === 'bottom' ? (halves[1] ?? halves[0]) : halves[0],
            face,
            animalA: mustBeAnimal(num(between[0], `links[${i}].between[0]`), `links[${i}].between`),
            animalB: mustBeAnimal(num(between[1], `links[${i}].between[1]`), `links[${i}].between`),
            directed: bool(l.directed),
        };
    });

    let nextHandCard = HAND_CARD_FIRST_ID;
    const hand: HandCard[] = list(root.hand, 'hand').map((c, i) => ({ id: nextHandCard++, type: str(c, `hand[${i}]`) }));

    const handCounts: { [playerId: number]: number } = {};
    const discardCounts: { [playerId: number]: number } = {};
    playerRows.forEach((p, i) => {
        const id = players[i].id;
        handCounts[id] = id === meId ? hand.length : num(p.hand, `players[${i}].hand`, 0);
        discardCounts[id] = num(p.discard, `players[${i}].discard`, 0);
    });

    let attack: BoardState['attack'] = null;
    if (root.attack !== undefined && root.attack !== null) {
        const a = obj(root.attack, 'attack');
        attack = {
            attackerId: mustBeAnimal(num(a.attacker, 'attack.attacker'), 'attack.attacker'),
            targetId: mustBeAnimal(num(a.target, 'attack.target'), 'attack.target'),
        };
    }

    const board: BoardState = {
        turnNo: num(root.turn, 'turn', 1),
        firstPlayerId: mustBePlayer(num(root.first_player, 'first_player', players[0].id), 'first_player'),
        foodBank: num(root.food_bank, 'food_bank', 0),
        passed: list(root.passed, 'passed').map((p, i) => mustBePlayer(num(p, `passed[${i}]`), `passed[${i}]`)),
        lastTurn: bool(root.last_turn),
        animals,
        poisoned,
        links,
        deckCount: num(root.deck, 'deck', 0),
        handCounts,
        discardCounts,
        hand,
        attack,
    };
    return { meId, seats: seatOrder(players, meId), board };
}
