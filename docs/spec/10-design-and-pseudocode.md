# 10 - Design and Pseudocode

How the game works inside, before we write code. Read 02 (loop), 03 (traits) and 05 (layers) first.

This file is a design, not code. Names can change. The shape should not: if the code needs a different shape, change this file first.

Pseudocode is PHP-like. `Board` is the table state in memory. `$ev` collects domain events.

## 1. Big picture

```mermaid
flowchart LR
  subgraph Client [TypeScript client]
    UI[Views and input] --> Core[ts/core: view model, event reducer]
  end
  subgraph Bga [BGA adapter]
    States[States/*.php] --> Game[Game.php: wiring]
  end
  subgraph App [Application]
    UC[Use cases: PlayCard, Feed, Attack, ...]
  end
  subgraph Dom [Domain, pure PHP]
    Board[Board]
    Rules[RuleSet and rule classes]
    Svc[Domain services: FoodService, AttackResolver, ...]
    Ports[[Ports: Dice, BoardRepository, CardZones, EventBus]]
  end
  subgraph Infra [Infrastructure]
    Repo[Bga repositories: DB, Deck]
    Subs[Subscribers: notify, stats, analytics]
  end
  Core -- "act*(...)" --> States
  States --> UC --> Svc
  Svc --> Board
  Svc --> Rules
  Svc --> Ports
  Ports -.implemented by.-> Repo
  Ports -.implemented by.-> Subs
  Subs -- "notifications" --> Core
```

Rules of the picture:

- Arrows point from caller to callee. Domain never calls BGA.
- The client only sends `act*` calls and draws notifications.
- Every state change in the domain becomes a `DomainEvent`. Subscribers turn events into notifications, stats and analytics.

## 2. One player action, step by step

Example: a player attacks with a Carnivorous.

```mermaid
sequenceDiagram
  participant C as Client
  participant S as Feeding state
  participant U as FeedingUseCase
  participant R as AttackResolver
  participant B as Board / Repository
  participant E as EventBus
  participant N as Notification subscriber

  C->>S: actFeed("attack", {attackerId, targetId})
  S->>S: check action is in getArgs() list
  S->>U: perform(player, action)
  U->>B: load Board
  U->>R: begin(attacker, target)
  R->>R: attacker and target checks
  alt defender must choose
    R-->>U: AwaitDefender(options)
    U->>B: save Board + attack_context
    U-->>S: NeedsDefender
    S-->>C: next state AttackResponse (active = defender)
  else no choice needed
    R->>R: apply defenses, eat, reactions
    R-->>U: Done
    U->>B: save Board
    U->>E: publish events
    E->>N: events to notifications
    U-->>S: EndsTurn
    S-->>C: next state NextFeedingPlayer
  end
```

The same pattern holds for every action:

1. State class checks the input is in the server's own list of legal actions.
2. Use case loads the `Board`, calls domain services, saves the `Board`.
3. Domain services return events. The use case publishes them.
4. The state class returns the next state.

## 3. State machine

```mermaid
stateDiagram-v2
  [*] --> NewTurn
  NewTurn --> NextDevelopmentPlayer
  NextDevelopmentPlayer --> Development: someone can still play
  Development --> NextDevelopmentPlayer
  NextDevelopmentPlayer --> RollFoodBank: all passed
  RollFoodBank --> NextFeedingPlayer
  NextFeedingPlayer --> Feeding: player has actions
  Feeding --> Feeding: free use (Grazing)
  Feeding --> NextFeedingPlayer: closing action or pass
  Feeding --> AttackResponse: defender must choose
  AttackResponse --> NextFeedingPlayer
  NextFeedingPlayer --> Extinction: all passed
  Extinction --> DrawCards
  Extinction --> EndScore: last turn
  DrawCards --> NewTurn
  EndScore --> [*]
```

Changes from 02-game-loop.md (applied there too):

- `CheckEndGame` is gone. `DrawCards` sets the last-turn flag when the deck is empty. `Extinction` goes to `EndScore` in the last turn and skips the draw phase.
- `NewTurn` only sets up the turn. It hands off to `NextDevelopmentPlayer`.
- Each `Next*Player` state keeps a cursor in globals. At the start of a phase, the cursor is the player before the first player, so the first pick is the first player.

## 4. Domain model

```
Board                          // aggregate root, loaded and saved per action
  players: list<PlayerId>       // clockwise order
  animals: map<AnimalId, Animal>
  links: list<TraitLink>
  foodBank: int
  turnNo: int
  firstPlayerId: PlayerId
  lastTurn: bool
  passed: set<PlayerId>         // for the current phase
  poisoned: set<AnimalId>       // attackers marked to die at extinction
  --
  animalsOf(player): list<Animal>
  foodNeed(animal): int         // 1 + sum of food modifiers (through FoodNeedRule)
  isFed(animal): bool           // tokens >= need  OR  Hibernation used this turn
  freeFatSlots(animal): int     // Fat Tissue traits without a fat token
  isProtectedBySymbiosis(animal): bool
  kill(animal): list<CardId>    // removes animal, its traits and links, returns cards for discard

Animal   { id, ownerId, position, red, blue, traits: list<AttachedTrait> }
AttachedTrait { cardId, traitId, face, used, lastUsedTurn, fat }
TraitLink     { cardId, traitId, animalA, animalB }       // animalA = symbiont

CardZones (port)              // deck, hands, discard piles, backed by BGA Deck
  draw(player, n), moveToAnimal(card, player), moveToTrait(card, animal),
  discard(cards, owner), handOf(player), deckCount(), discardCount(player)
```

Why two stores: the `Board` holds table rules state. `CardZones` holds cards that are not on the table (deck, hands, discard). Card ids are shared, so cards move between the two.

Value objects: `PlayerId`, `AnimalId`, `CardId`, `TraitId`, `Color` (`Red`, `Blue`), `Face` (`Top`, `Bottom`).

## 5. Rules as pluggable classes

`RuleSet` is built once per request from the active extensions. Services read it. Nobody else knows which traits exist.

```
RuleSet
  traits: map<TraitId, TraitDefinition>
  cards:  list<CardDefinition>
  foodBank: FoodBankRule
  placement: list<PlacementRule>
  attackerRules: list<AttackerRule>
  targetRules: list<TargetRule>
  defenses: DefenseOrder                  // forced list, optional list
  afterEat: list<AfterEatRule>
  foodNeed: list<FoodNeedRule>
  foodGate: list<FoodGateRule>            // can this animal receive this token now?
  foodReceived: list<FoodReceivedRule>    // reactions after a token is received
  feedingActions: list<FeedingAction>
  extinction: list<ExtinctionRule>
  score: list<ScoreRule>
  phaseHooks: list<PhaseHook>
```

Two hooks are new compared to 04-extensions.md: `FoodGateRule` and `FoodReceivedRule`. Both were needed for Symbiosis, Communication and Cooperation.

```php
interface Extension { id(); cards(); traits(); ruleModules(); minPlayers(); maxPlayers(); }

final class RuleSetBuilder {
    public function build(array $extensions): RuleSet {
        $rs = new RuleSetBuilderState();
        foreach ($extensions as $ext) {              // base game first, then by id
            foreach ($ext->traits() as $t) $rs->addTrait($t);   // duplicate id = error
            foreach ($ext->cards()  as $c) $rs->addCard($c);
            foreach ($ext->ruleModules() as $m) $rs->register($m);  // sorted by hook interface
        }
        $rs->assertEveryTraitHasCardData();          // startup check, fail early
        $rs->assertDefenseOrderListsEveryDefense();
        return $rs->freeze();
    }
}
```

### Trait to rule classes

| Trait | Classes (hook) |
|---|---|
| Carnivorous | `CarnivorousAttacker` (AttackerRule), `AttackFeedingAction` (FeedingAction) |
| Fat Tissue | `FatStorage` (FoodGateRule, part of FoodService), `FatConversionAction` (FeedingAction) |
| High Body Weight | `HighBodyWeightTarget` (TargetRule), `FoodNeed +1` from `TraitDefinition` |
| Burrowing | `BurrowingTarget` (TargetRule) |
| Sharp Vision, Camouflage | `CamouflageTarget` (TargetRule) reads Sharp Vision |
| Swimming | `SwimmingTarget` (TargetRule) |
| Running | `RunningDefense` (DefenseRule, optional) |
| Mimicry | `MimicryDefense` (DefenseRule, forced) |
| Tail Loss | `TailLossDefense` (DefenseRule, optional) |
| Poisonous | `PoisonousAfterEat` (AfterEatRule) |
| Scavenger | `ScavengerAfterEat` (AfterEatRule), `ScavengerPlacement` (PlacementRule) |
| Grazing | `GrazingAction` (FeedingAction, free) |
| Piracy | `PiracyAction` (FeedingAction) |
| Hibernation Ability | `HibernationAction` (FeedingAction) |
| Parasite | `FoodNeed +2` from `TraitDefinition`, placement OPPONENT_ANIMAL |
| Communication | `CommunicationReaction` (FoodReceivedRule) |
| Cooperation | `CooperationReaction` (FoodReceivedRule) |
| Symbiosis | `SymbiosisTarget` (TargetRule), `SymbiosisGate` (FoodGateRule) |

Examples:

```php
final class CamouflageTarget implements TargetRule {
    public function allows(Board $b, Animal $attacker, Animal $target): bool {
        return !$target->has('camouflage') || $attacker->has('sharp_vision');
    }
}
final class SwimmingTarget implements TargetRule {
    public function allows(Board $b, Animal $attacker, Animal $target): bool {
        return $attacker->has('swimming') === $target->has('swimming');
    }
}
final class HighBodyWeightTarget implements TargetRule {
    public function allows(Board $b, Animal $attacker, Animal $target): bool {
        return !$target->has('high_body_weight') || $attacker->has('high_body_weight');
    }
}
final class BurrowingTarget implements TargetRule {
    public function allows(Board $b, Animal $attacker, Animal $target): bool {
        return !($target->has('burrowing') && $b->isFed($target));
    }
}
final class SymbiosisTarget implements TargetRule {
    public function allows(Board $b, Animal $attacker, Animal $target): bool {
        return !$b->isProtectedBySymbiosis($target);
    }
}
```

`Animal::has($traitId)` reads the single traits on that animal. A pairwise trait is read through `Board::linksOf($animal)`.

## 6. Pseudocode by phase

### 6.1 Setup

```php
setupNewGame(players, options):
    $extensions = ExtensionRegistry::activeFrom($options);        // base always, plus chosen
    $rules      = RuleSetBuilder::build($extensions);
    $repo->saveActiveExtensions($extensions);
    $sets       = count($players) >= 5 ? 2 : 1;                   // 07-cards.md
    $deck       = DeckBuilder::build($rules->cards, $sets);       // list of card ids
    $cards->create($deck, 'deck');  $cards->shuffle('deck');
    foreach ($players as $p) $cards->draw($p, 6);                 // hand
    globals: turn_no = 0, last_turn = false, first_player_id = (BGA's first player)
    stats: initialize all
    return NewTurn::class
```

### 6.2 NewTurn

```php
onEnteringState():
    $b = $repo->load();
    $b->turnNo++;
    if ($b->turnNo > 1) $b->firstPlayerId = $b->nextClockwise($b->firstPlayerId);
    $b->passed->clear();  $b->poisoned->clear();
    $cursor->set(devel, $b->playerBefore($b->firstPlayerId));
    $repo->save($b);  $ev->publish(new TurnStarted($b->turnNo, $b->firstPlayerId));
    return NextDevelopmentPlayer::class
```

### 6.3 Development

```php
// state: Development (ACTIVE_PLAYER)
getArgs(): [ 'hand' => handOf(active), 'animals' => ..., 'legalPlacements' => PlacementService::legal(active) ]

actPlayAnimal(cardId):
    require cardId in handOf(active)
    $b->addAnimal(new Animal($cardId, active, $b->nextPosition(active)));
    $cards->moveToAnimal($cardId, active);
    save; publish(AnimalPlayed);
    return NextDevelopmentPlayer::class

actPlayTrait(cardId, animalId, face):
    $def     = $rules->cardOf($cardId);
    $traitId = $def->traitAt($face) ?? throw UserException;       // bottom may not exist
    $trait   = $rules->trait($traitId);
    $animal  = $b->animal($animalId);
    Placement::check($trait->placement, active, $animal);         // own / opponent
    foreach ($rules->placement as $r) $r->check($b, $trait, $animal);   // unique, scavenger vs carnivorous
    $animal->attach($cardId, $traitId, $face);
    $cards->moveToTrait($cardId, $animalId);
    save; publish(TraitPlayed(cardId, traitId, face, animalId));
    return NextDevelopmentPlayer::class

actPlayPairTrait(cardId, animalA, animalB, face):    // Communication, Cooperation, Symbiosis
    require both animals belong to active, A != B
    require no link of the same trait id between A and B
    $b->addLink(new TraitLink($cardId, $traitId, A, B));          // A = symbiont for Symbiosis
    ...

actPass(): $b->pass(active); publish(PlayerPassed); return NextDevelopmentPlayer::class

zombie(): return actPass()
```

```php
// game state NextDevelopmentPlayer
onEnteringState():
    loop over players once, starting after the cursor:
        $p = next player not in passed
        if none: return RollFoodBank::class
        if handOf($p) is empty: $b->pass($p); publish(PlayerPassed); continue
        activate($p); cursor = $p; return Development::class
```

### 6.4 Food bank

```php
// game state RollFoodBank
$rule = $rules->foodBank;                       // data: dice and bonus per player count
$dice = $dice->rollMany($rule->diceCount(count($b->players)));
$b->foodBank = array_sum($dice) + $rule->bonus(count($b->players));
cursor = player before first player (feeding);  $b->passed->clear();
publish(FoodBankRolled($dice, $b->foodBank));
return NextFeedingPlayer::class
```

`Dice` is a port. Tests give a fixed list of rolls.

### 6.5 Feeding

A feeding action is a small object. Core actions and trait actions share one interface, so the `Feeding` state has no `if (trait)`.

```php
interface FeedingAction {
    public function id(): string;                    // 'take_food', 'attack', 'grazing', ...
    public function kind(): ActionKind;              // FREE (turn goes on) or CLOSING (turn ends)
    /** @return list<Option> concrete legal options for this player now */
    public function options(Board $b, PlayerId $p, RuleSet $r): array;
    public function perform(Board $b, PlayerId $p, Option $o, FeedingContext $c): ActionResult;
}
```

`ActionKind` is data, so it is a one-line change per trait. Decided (open-questions.md, item 35): Grazing, Piracy and Hibernation are FREE. Take food, attack and fat conversion are CLOSING.

```php
final class PossibleActions {
    public function for(Board $b, PlayerId $p, RuleSet $r): ActionList {
        $list = new ActionList();
        foreach ($r->feedingActions as $a)           // includes TakeFoodAction
            foreach ($a->options($b, $p, $r) as $o) $list->add($a, $o);
        return $list;
    }
}

final class TakeFoodAction implements FeedingAction {   // CLOSING
    public function options(Board $b, PlayerId $p, RuleSet $r): array {
        if ($b->foodBank <= 0) return [];
        $out = [];
        foreach ($b->animalsOf($p) as $a)
            if ($this->food->canReceive($b, $a, Color::Red))
                $out[] = new Option(animalId: $a->id, forced: !$b->isFed($a));
        return $out;       // forced = unfed animal. A FED animal with free fat is optional.
    }
    public function perform(Board $b, PlayerId $p, Option $o, FeedingContext $c): ActionResult {
        $this->food->takeFromBank($b, $o->animalId, $c->events);
        return ActionResult::endsTurn();
    }
}
```

`Feeding` state:

```php
getArgs():
    $list = PossibleActions::for($b, active, $rules);
    return [ 'actions' => $list->toClient(), 'canPass' => !$list->hasForced(), 'foodBank' => $b->foodBank ];

actFeed(string $actionId, array $option):
    $list   = PossibleActions::for(...);                          // recompute, never trust the client
    $action = $list->find($actionId, $option) ?? throw new UserException(...);
    $res    = $feeding->perform($b, active, $action);             // load, perform, save, publish
    return match ($res->kind) {
        NeedsDefender => switchActivePlayer($res->defenderId) . AttackResponse::class,
        StaysInTurn   => Feeding::class,                          // FREE action, e.g. Grazing
        EndsTurn      => NextFeedingPlayer::class,
    };

actPass():
    if (PossibleActions::for(...)->hasForced()) throw new UserException('You must take food');
    $b->pass(active); publish(PlayerPassed); return NextFeedingPlayer::class

zombie(): if can pass -> actPass(); else take food on the first legal animal.
```

```php
// game state NextFeedingPlayer
onEnteringState():
    for each player after the cursor (at most once around):
        $p = next player not in passed;   if none: return Extinction::class
        cursor = $p
        $list = PossibleActions::for($b, $p, $rules);
        if ($list->withoutKind('fat_conversion')->isEmpty() && $autoFat->wouldFeedAnAnimal($b, $p)) {
            $autoFat->run($b, $p, $ev);                           // owner rule, item 27
            $list = PossibleActions::for($b, $p, $rules);
        }
        if ($list->isEmpty()) { $b->pass($p); publish(PlayerAutoPassed($p)); continue; }
        activate($p);  return Feeding::class
    return Extinction::class
```

Auto fat conversion (decided, open-questions.md, items 27 and 33):

```php
final class AutoFatConversion {
    public function wouldFeedAnAnimal(Board $b, PlayerId $p): bool {
        foreach ($b->animalsOf($p) as $a)
            if (!$b->isFed($a) && $b->fatTokens($a) >= $b->missingFood($a)) return true;
        return false;
    }
    public function run(Board $b, PlayerId $p, Events $ev): void {
        foreach ($b->animalsOf($p) as $a) {
            if ($b->isFed($a)) continue;
            $need = $b->missingFood($a);
            if ($b->fatTokens($a) >= $need) $this->convert($b, $a, $need, $ev);   // only what is needed
        }
    }
}
```

`convert` moves fat tokens to blue tokens. Source is `FatConversion`, so Cooperation does not fire.

### 6.6 Receiving food

All tokens go through one service. This is where Symbiosis, Fat Tissue, Communication and Cooperation meet.

```php
final class FoodService {
    public function canReceive(Board $b, Animal $a, Color $c): bool {
        foreach ($this->rules->foodGate as $g) if (!$g->allows($b, $a, $c)) return false;   // Symbiosis
        return !$b->isFed($a) || $b->freeFatSlots($a) > 0;
    }

    public function takeFromBank(Board $b, AnimalId $id, Events $ev): void {
        $a = $b->animal($id);
        require $b->foodBank > 0 && $this->canReceive($b, $a, Color::Red);
        $b->foodBank--;
        $this->receive($b, $a, Color::Red, Source::Bank, $ev, new Visited());
    }

    /** Give one token. Used for every source: bank, eating, trait, Piracy, Cooperation, ... */
    public function receive(Board $b, Animal $a, Color $c, Source $s, Events $ev, Visited $v): void {
        if (!$this->canReceive($b, $a, $c)) { $ev->add(new TokenLost($a->id, $c, $s)); return; }
        if ($b->isFed($a)) { $a->storeFat();       $ev->add(new FatStored($a->id)); }
        else               { $a->add($c);          $ev->add(new FoodReceived($a->id, $c, $s)); }
        foreach ($this->rules->foodReceived as $r)
            $r->after($b, $a, $c, $s, $ev, $v, $this);        // Communication, Cooperation
    }
}

final class CooperationReaction implements FoodReceivedRule {
    public function after(Board $b, Animal $a, Color $c, Source $s, Events $ev, Visited $v, FoodService $f): void {
        if ($s === Source::FatConversion) return;                    // decided, item 5
        foreach ($b->linksOf($a, 'cooperation') as $link) {
            if (!$v->markLink($link)) continue;                      // loop guard: each link once per original token
            $f->receive($b, $b->partnerOf($link, $a), Color::Blue, Source::Cooperation, $ev, $v);
        }
    }
}

final class CommunicationReaction implements FoodReceivedRule {
    public function after(...): void {
        if ($s !== Source::Bank || $c !== Color::Red) return;
        foreach ($b->linksOf($a, 'communication') as $link) {
            if (!$v->markLink($link) || $b->foodBank <= 0) continue;
            $partner = $b->partnerOf($link, $a);
            if (!$f->canReceive($b, $partner, Color::Red)) continue;
            $b->foodBank--;
            $f->receive($b, $partner, Color::Red, Source::Bank, $ev, $v);
        }
    }
}
```

The sketch above is the first design. As built (open-questions.md, items 48, 49, 58), the chain is a list of moves the owner picks from:

```php
FoodChain::give(board, animal, red, tokens = 1): FoodWave
    the animal takes up to `tokens`; the chain starts with it as "has food" (most tokens at once, got red)
    run()

run():
    moves = every unused link, both directions, where
            from has food, the trait fires from it (Communication: it got red), the partner can take a token,
            Communication: the bank has a token
    no move   -> done
    one move  -> fire it, loop
    two moves -> stop: FoodWave.pending = ShareWave (saved in `share_context`), the owner picks

fire(move):
    tokens = Communication ? 1 red from the bank : carry(from) blue
    the partner takes as many as it can; the link is used; the partner has food with what it took

FoodChain::pick(board, wave, linkId, toAnimal) -> fire(that move), run()
```

`ShareWave` holds the picker (`ownerId`), the animals with food, the used links, and two flags for what comes after the chain: `afterFreeAction` (Piracy: the turn goes on) and `afterEatBy` (an eaten animal: the Scavenger's token comes after the attacker's chain).

Decided (open-questions.md, item 36):

- A token that goes into a Fat Tissue counts as received, so Cooperation fires.
- A token that nobody can take (FED animal, no free fat) is lost.
- Symbiosis gates every source: bank, Cooperation, Communication. It is checked when the token arrives, after the receiving animal got its own token. So if a token makes the symbiont FED, the reaction token reaches the protected animal right after.

### 6.7 Attack

An attack can stop and wait for the defender. So the attack is a small resumable state, saved in the `attack_context` global.

```php
final class PendingAttack {                     // serialized to JSON
    AnimalId $attacker;
    AnimalId $target;
    array    $applied;                          // defense ids already used on the current target
    bool     $declined;                         // the defender gave up the optional defenses
}

interface DefenseRule {
    public function id(): string;
    public function isAvailable(Board $b, PendingAttack $p): bool;       // trait present, not used up
    public function options(Board $b, PendingAttack $p): ?array;         // null = no choice
    public function apply(Board $b, PendingAttack $p, mixed $choice, Events $ev): DefenseResult;
}
// DefenseResult: Stopped | Redirected(newTarget) | Failed
```

```php
final class AttackResolver {
    public function begin(Board $b, AnimalId $att, AnimalId $tgt, Events $ev): AttackStep {
        foreach ($this->rules->attackerRules as $r) $r->assertAllows($b, $att);      // throws UserException
        foreach ($this->rules->targetRules   as $r) $r->assertAllows($b, $att, $tgt);
        $b->animal($att)->trait('carnivorous')->markUsed($b->turnNo);                // one attack per turn
        $ev->add(new AttackStarted($att, $tgt));
        return $this->advance($b, new PendingAttack($att, $tgt), $ev);
    }

    public function resume(Board $b, PendingAttack $p, ?DefenseChoice $choice, Events $ev): AttackStep {
        if ($choice === null) $p->declined = true;
        else {
            $d   = $this->rules->defenses->get($choice->defenseId);
            require $d->isAvailable($b, $p) && !in_array($d->id(), $p->applied);
            $res = $d->apply($b, $p, $choice->option, $ev);
            if ($step = $this->handle($res, $d, $b, $p, $ev)) return $step;
        }
        return $this->advance($b, $p, $ev);
    }

    private function advance(Board $b, PendingAttack $p, Events $ev): AttackStep {
        while (true) {
            $avail = $this->rules->defenses->availableFor($b, $p);    // not applied yet, configured order
            if ($forced = $avail->firstForced()) {
                $opts = $forced->options($b, $p);
                if ($opts !== null && count($opts) > 1) return AttackStep::awaitDefender($forced, $opts);
                $res = $forced->apply($b, $p, $opts[0] ?? null, $ev);   // no real choice: apply now
                if ($step = $this->handle($res, $forced, $b, $p, $ev)) return $step;
                continue;
            }
            if (!$p->declined && $avail->hasOptional()) return AttackStep::awaitDefender($avail->optional());
            return $this->eat($b, $p, $ev);
        }
    }

    private function handle(DefenseResult $res, DefenseRule $d, Board $b, PendingAttack $p, Events $ev): ?AttackStep {
        return match ($res->kind) {
            Stopped    => AttackStep::done(),                       // target survives
            Redirected => $this->redirect($p, $res->newTarget),     // applied[] reset, loop goes on
            Failed     => $this->markApplied($p, $d),               // e.g. Running roll 1-3
        };
    }

    private function eat(Board $b, PendingAttack $p, Events $ev): AttackStep {
        $victim   = $b->animal($p->target)->snapshot();             // before removal, for reactions
        $attacker = $b->animal($p->attacker);
        $cards    = $b->kill($b->animal($p->target));
        $this->cards->discard($cards, $victim->ownerId);
        $ev->add(new AnimalEaten($p->attacker, $victim->id));
        for ($i = 0; $i < 2; $i++) $this->food->receive($b, $attacker, Color::Blue, Source::Eat, $ev, new Visited());
        foreach ($this->rules->afterEat as $r) $r->after($b, $attacker, $victim, $ev);
        return AttackStep::done();
    }
}
```

Defenses:

```php
final class MimicryDefense implements DefenseRule {            // forced, first in the list
    public function isAvailable(Board $b, PendingAttack $p): bool {
        $t = $b->animal($p->target)->trait('mimicry');
        return $t !== null && !$t->used && $this->legalRedirects($b, $p) !== [];
    }
    public function options(Board $b, PendingAttack $p): ?array { return $this->legalRedirects($b, $p); }
    public function apply(Board $b, PendingAttack $p, mixed $choice, Events $ev): DefenseResult {
        $b->animal($p->target)->trait('mimicry')->markUsed($b->turnNo);       // used only when it redirects
        $ev->add(new AttackRedirected($p->target, $choice));
        return DefenseResult::redirected(new AnimalId($choice));
    }
    private function legalRedirects(Board $b, PendingAttack $p): array {
        // other animals of the target's owner, never the attacker or the target,
        // that pass every TargetRule against the attacker
    }
}

final class RunningDefense implements DefenseRule {            // optional
    public function apply(...): DefenseResult {
        $roll = $this->dice->roll();
        $ev->add(new RunningRolled($p->target, $roll));
        return $roll >= 4 ? DefenseResult::stopped() : DefenseResult::failed();
    }
}

final class TailLossDefense implements DefenseRule {           // optional
    public function options(...): ?array { return the trait card ids of the target; }   // may include itself
    public function apply(Board $b, PendingAttack $p, mixed $choice, Events $ev): DefenseResult {
        $card = $b->animal($p->target)->detach($choice);
        $this->cards->discard([$card], $b->animal($p->target)->ownerId);
        $ev->add(new TailLost($p->target, $choice));
        $this->food->receive($b, $b->animal($p->attacker), Color::Blue, Source::Eat, $ev, new Visited());   // one blue
        return DefenseResult::stopped();
    }
}
```

After-eat rules:

```php
final class PoisonousAfterEat implements AfterEatRule {
    public function after(Board $b, Animal $attacker, AnimalSnapshot $victim, Events $ev): void {
        if ($victim->has('poisonous')) $b->poisoned->add($attacker->id);
    }
}
final class ScavengerAfterEat implements AfterEatRule {
    public function after(Board $b, Animal $attacker, AnimalSnapshot $victim, Events $ev): void {
        // first animal with Scavenger, starting with the attacker's owner, then clockwise
        foreach ($b->animalsClockwiseFrom($attacker->ownerId) as $a)
            if ($a->has('scavenger') && $a->id !== $attacker->id) {
                $this->food->receive($b, $a, Color::Blue, Source::Scavenger, $ev, new Visited());
                return;                                           // only one gets it
            }
    }
}
```

The `AttackResponse` state:

```php
getArgs(): [ 'attack' => $pending, 'choices' => $step->choices ]
actUseDefense(string $defenseId, mixed $option): $step = $resolver->resume($b, $pending, new DefenseChoice(...), $ev); return $this->next($step)
actDeclineDefense():                              $step = $resolver->resume($b, $pending, null, $ev);                   return $this->next($step)
zombie():                                         return actDeclineDefense()   // or the first forced option

next($step): $step->isDone() ? (switch active player back; NextFeedingPlayer::class) : AttackResponse::class
```

### 6.8 Other feeding traits

```php
final class GrazingAction implements FeedingAction {            // FREE
    options: one per own animal with 'grazing' that is not used this turn, if foodBank > 0
    perform: $b->foodBank--; mark used; publish(FoodDestroyed); return ActionResult::staysInTurn();
}
final class PiracyAction implements FeedingAction {             // FREE (item 35)
    options: (pirate, victim) pairs: pirate has 'piracy' and is not used; victim is another animal
             with tokens > 0 that is not FED
    perform: remove one token from victim (red first, then blue); mark used;
             $c->turnFlags->add('piracy');                       // the turn must close with take food or attack
             $food->receive($b, $pirate, Color::Blue, Source::Piracy, ...); return staysInTurn();
}
final class HibernationAction implements FeedingAction {        // FREE (item 35)
    options: animals with 'hibernation_ability', not FED, not $b->lastTurn,
             lastUsedTurn !== turnNo - 1
    perform: mark used (sets lastUsedTurn = turnNo); the animal counts as FED this turn; staysInTurn();
}
final class FatConversionAction implements FeedingAction {      // CLOSING
    options: unfed animals with fat tokens; count 1..min(fat, missing food);
             none if the 'piracy' turn flag is set (Piracy needs take food or attack)
    perform: convert(count) with Source::FatConversion; endsTurn();
}
final class AttackFeedingAction implements FeedingAction {      // CLOSING
    options: (attacker, target) pairs that pass every AttackerRule and TargetRule
    perform: $step = $resolver->begin(...); return $step->needsDefender() ? needsDefender(...) : endsTurn();
}
```

### 6.9 Extinction, draw, end

```php
// Extinction (game state)
$doomed = $b->animals->filter(fn($a) => !$b->isFed($a) || $b->poisoned->has($a->id));
foreach ($doomed as $a) $ev->add(new AnimalDied($a->id, $b->poisoned->has($a->id) ? 'poisoned' : 'starved'));
foreach ($doomed as $a) $cards->discard($b->kill($a), $a->ownerId);     // links to survivors go too
foreach ($rules->extinction as $r) $r->apply($b, $ev);
$b->foodBank = 0;
return $b->lastTurn ? EndScore::class : DrawCards::class;

// DrawCards (game state)
$need = [];
foreach ($b->playersFrom($b->firstPlayerId) as $p)
    $need[$p] = (animals($p) === 0 && hand($p) === 0) ? 6 : 1 + count(animals($p));
deal one card at a time, clockwise, until every $need is met or the deck is empty;
foreach ($b->animals as $a) { $a->clearFoodTokens(); /* fat stays */ $a->resetUsedTraits(); }
if ($cards->deckCount() === 0) $b->lastTurn = true;                      // the next turn is the last
publish(CardsDealt per player, private);  return NewTurn::class;

// EndScore (game state)
foreach ($players as $p) {
    $vp = 0;
    foreach ($b->animalsOf($p) as $a) {
        $vp += 2;                                                         // surviving animal
        foreach ($a->traits as $t) $vp += 1 + $rules->trait($t->traitId)->foodModifier;
    }
    $vp += count($b->linksOwnedBy($p));                                   // 1 VP per pairwise card, once
    foreach ($rules->score as $s) $vp += $s->extra($b, $p);
    $playerScore->set($p, $vp);
    $playerScoreAux->set($p, $cards->discardCount($p));                   // tie break
}
stats: final values;  return 99
```

Scoring note: traits on an animal score for the animal's owner, so a Parasite scores for the owner of the animal it sits on (decided, open-questions.md, item 37).

## 7. Persistence

- Each action: `load()` builds the `Board` from `animal`, `animal_trait`, `trait_link` and globals. Tables are small, so this is cheap.
- `save()` compares the `Board` with the snapshot taken at load and writes only changed rows.
- BGA runs one action at a time per table, in one transaction. A failed action rolls back, so partial writes cannot happen.
- Pending attack and cursors live in globals (`attack_context`, `cursor_devel`, `cursor_feed`), not in memory.
- Only the repository runs SQL. Domain code never sees a table name.

## 8. Client (TypeScript)

```
src/ts/core/           no BGA, no DOM
  model.ts             BoardView: animals, traits, links, foodBank, hands (view model)
  events.ts            event types, same names as DomainEvent (schema_version checked)
  reducer.ts           apply(model, event) -> model          // the only place that changes the view model
src/ts/bga/            BGA glue
  Game.ts              setup(gamedatas): build model; register notification handlers
  States/*.ts          one class per state: onEnteringState(args), build buttons from args
  views/               Animal, Trait (rotates 180 for Face.Bottom), FoodBank, Hand
```

Flow:

1. `setup(gamedatas)` builds `BoardView` from the snapshot (`getAllDatas()` on the server).
2. A notification arrives. The handler calls `reducer.apply(model, event)`, then asks the views to animate the change.
3. On `onEnteringState(stateName, args)`, the state class draws the buttons the server listed. A click calls `bgaPerformAction('actFeed', {actionId, option})`.
4. The client never decides if a move is legal.

## 9. Test plan hooks

The domain runs without BGA, so tests are scenarios:

```php
Scenario::players(2)
    ->animal('A1', owner: 1, traits: ['carnivorous'])
    ->animal('B1', owner: 2, traits: ['running', 'mimicry'])
    ->animal('B2', owner: 2, traits: [])
    ->foodBank(0)
    ->dice([5])
    ->when(Attack('A1', 'B1'))
    ->then(AwaitsDefender(player: 2, forced: 'mimicry', options: ['B2']))
    ->when(Defend('mimicry', 'B2'))
    ->then(AnimalEaten('A1', 'B2'), FoodReceived('A1', Blue, 2));
```

- A fake `Dice`, in-memory `BoardRepository`, and a recording `EventBus` replace the ports.
- The same scenario files can later run against another implementation (05, Portability rule 9).
- Test list: 06-testing.md.

## 10. Build order

Superseded by 12-implementation-plan.md (vertical slices, one trait at a time). The list below shows the layers in the order they are first needed.

1. Domain core: value objects, `Board`, `Animal`, `TraitDefinition`, `RuleSet`, `DeckBuilder`, card data for the base game.
2. Rules without choices: food need, `isFed`, scoring, extinction, draw. Tests first.
3. `FoodService` with Fat Tissue, then Symbiosis gate, Communication, Cooperation.
4. Attack: attacker and target rules, then `AttackResolver` and the defenses. Scenario tests for each trait.
5. Feeding: `PossibleActions`, forced take, auto fat, `NextFeedingPlayer`.
6. Application layer: use cases.
7. BGA adapter: `Game.php` wiring, repositories, state classes, notification subscriber.
8. Client: model, reducer, views, states.
9. Analytics and stats subscribers.
10. Play tests in Studio, using the first-turn scenario.

Milestone check: after step 4 the whole rule set can be played in tests with no BGA at all.

## 11. Risks and checks

| Risk | Check |
|---|---|
| BGA state class wiring (how services reach a state class) | Read the Reversi and Hearts tutorials before step 7. Keep wiring in `Game.php`. |
| `Deck` component limits (card id is a string in our data, an int in BGA) | `card_type` holds the string id. Keep a map in `CardCatalog`. Checked in step 7. |
| Interrupt state (`AttackResponse`) changes the active player | Prototype it early in Studio with a fake attack. |
| Chains of tokens (Communication, Cooperation) | Scenario tests with rings of 3 animals. |
| Extension hooks too coarse or too fine | Add the first fake extension in tests (one new trait). If it needs a core edit, the hooks are wrong. |
| Rules not covered by the sources | Add to `open-questions.md`, never guess in code. |
