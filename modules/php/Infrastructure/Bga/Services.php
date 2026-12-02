<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga;

use Bga\GameFramework\Bga;
use Bga\GameFramework\Components\Deck;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\ActionAvailability;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\Attack;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\AttackFlow;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\DealCards;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\Defend;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\FinalScore;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\LeaveFeeding;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\NextActor;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\PassDevelopment;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\PassFeeding;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\PassPlayer;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\PlayAnimal;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\PlayTrait;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\RollFoodBank;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\RunExtinction;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\FreeActions;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\ZombieMoves;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\ShareFood;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\GrazingAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\HibernationAction;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Feeding\PiracyAction;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\StartTurn;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\TakeFood;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\UpdateLiveScore;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\UseFat;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\CardCatalog;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\CardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\AttackRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Defense\AttackResolver;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\DevelopmentRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\DrawRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\ExtinctionRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FatRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodChain;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Food\FoodGate;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FoodBankRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\PlacementRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Predation;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Scoring;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Subscribers\LiveScoreSubscriber;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Subscribers\NotificationSubscriber;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Subscribers\StatsSubscriber;
use Closure;

/**
 * Wiring: builds the object graph once per request. State classes get use cases from here.
 * It is the only place that knows which implementation sits behind each port.
 */
final class Services
{
    public readonly CardCatalog $catalog;
    public readonly BoardRepository $boards;
    public readonly CardZones $cards;
    public readonly StartTurn $startTurn;
    public readonly NextActor $nextActor;
    public readonly PassPlayer $passPlayer;
    public readonly PassDevelopment $passDevelopment;
    public readonly RollFoodBank $rollFoodBank;
    public readonly PlayAnimal $playAnimal;
    public readonly PlayTrait $playTrait;
    public readonly Attack $attack;
    public readonly Defend $defend;
    public readonly TakeFood $takeFood;
    public readonly ShareFood $shareFood;
    public readonly FreeActions $freeActions;
    public readonly ZombieMoves $zombieMoves;
    public readonly UseFat $useFat;
    public readonly PassFeeding $passFeeding;
    public readonly RunExtinction $runExtinction;
    public readonly DealCards $dealCards;
    public readonly FinalScore $finalScore;

    /**
     * @param Closure(): list<int> $playerOrder player ids, clockwise
     * @param Closure(int): string $playerName
     */
    public function __construct(
        Bga $bga,
        Deck $deck,
        Db $db,
        Closure $playerOrder,
        Closure $playerName,
    ) {
        $this->catalog = BaseGame::catalog();
        $this->boards = new BgaBoardRepository($bga->globals, $db, $playerOrder, $this->catalog);
        $this->cards = new BgaCardZones($deck);
        $scoreBoard = new BgaScoreBoard($bga->playerScore, $bga->playerScoreAux);
        $scoring = new Scoring();
        $events = new BgaEventBus([
            new NotificationSubscriber($bga->notify, $playerName),
            new StatsSubscriber($bga->tableStats, $bga->playerStats),
            new LiveScoreSubscriber(new UpdateLiveScore($this->boards, $this->cards, $scoreBoard, $scoring)),
        ]);
        $gate = new FoodGate();
        $food = new FoodChain($gate);
        $attackRule = new AttackRule(gate: $gate);
        $feeding = new FeedingOptions($attackRule, $gate);
        $dice = new BgaDice();
        $resolver = new AttackResolver(
            new Predation($attackRule, $food),
            BaseGame::defenseRules($attackRule, $dice),
            BaseGame::defenseOrder(),
        );
        $attackFlow = new AttackFlow($this->boards, $this->cards, $events, $resolver);

        $this->startTurn = new StartTurn($this->boards, $events);
        $leaveFeeding = new LeaveFeeding(new FatRule());
        $this->nextActor = new NextActor($this->boards, $events, new ActionAvailability($this->cards, $feeding), $leaveFeeding);
        $this->passPlayer = new PassPlayer($this->boards, $events);
        $this->passDevelopment = new PassDevelopment($this->boards, $this->cards, new DevelopmentRule(), $this->passPlayer);
        $this->rollFoodBank = new RollFoodBank($this->boards, $events, $dice, new FoodBankRule());
        $this->playAnimal = new PlayAnimal($this->boards, $this->cards, $events);
        $this->playTrait = new PlayTrait($this->boards, $this->cards, $events, $this->catalog, new PlacementRule($this->catalog));
        $this->attack = new Attack($this->boards, $events, $feeding, $resolver, $attackFlow);
        $this->defend = new Defend($this->boards, $resolver, $attackFlow);
        $this->takeFood = new TakeFood($this->boards, $events, $feeding, $food);
        $this->shareFood = new ShareFood($this->boards, $events, $food, $feeding);
        $this->zombieMoves = new ZombieMoves($this->boards, $this->cards, $feeding);
        $this->freeActions = new FreeActions(
            $this->boards,
            $events,
            $feeding,
            new GrazingAction(),
            new PiracyAction($gate),
            new HibernationAction(),
            $food,
        );
        $this->useFat = new UseFat($this->boards, $events, $feeding);
        $this->passFeeding = new PassFeeding($this->boards, $events, $feeding, $leaveFeeding);
        $this->runExtinction = new RunExtinction($this->boards, $this->cards, $events, new ExtinctionRule());
        $this->dealCards = new DealCards($this->boards, $this->cards, $events, new DrawRule());
        $this->finalScore = new FinalScore(
            $this->boards,
            $this->cards,
            $events,
            $scoreBoard,
            $scoring,
        );
    }
}
