<?php

declare(strict_types=1);

namespace Tests\Support;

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
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\BaseGame;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\CardCatalog;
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

/**
 * The same wiring as Infrastructure/Bga/Services, with in-memory fakes for every port.
 * Tests drive a whole game through the use cases with it, without BGA.
 */
final class TestGame
{
    public readonly CardCatalog $catalog;
    public readonly InMemoryBoardRepository $boards;
    public readonly RecordingEventBus $events;
    public readonly RecordingScoreBoard $scores;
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
    public readonly UpdateLiveScore $liveScore;

    /**
     * @param list<int> $dice        food bank rolls
     * @param list<int> $defenseDice Running rolls
     */
    public function __construct(
        Board $board,
        public readonly InMemoryCardZones $cards,
        array $dice = [],
        array $defenseDice = [],
    ) {
        $this->boards = new InMemoryBoardRepository($board);
        $this->events = new RecordingEventBus();
        $this->scores = new RecordingScoreBoard();
        $this->catalog = BaseGame::catalog();
        $gate = new FoodGate();
        $food = new FoodChain($gate);
        $attackRule = new AttackRule(gate: $gate);
        $feeding = new FeedingOptions($attackRule, $gate);
        $resolver = new AttackResolver(
            new Predation($attackRule, $food),
            BaseGame::defenseRules($attackRule, new FixedDice($defenseDice)),
            BaseGame::defenseOrder(),
        );
        $attackFlow = new AttackFlow($this->boards, $this->cards, $this->events, $resolver);

        $this->startTurn = new StartTurn($this->boards, $this->events);
        $leaveFeeding = new LeaveFeeding(new FatRule());
        $this->nextActor = new NextActor($this->boards, $this->events, new ActionAvailability($this->cards, $feeding), $leaveFeeding);
        $this->passPlayer = new PassPlayer($this->boards, $this->events);
        $this->passDevelopment = new PassDevelopment($this->boards, $this->cards, new DevelopmentRule(), $this->passPlayer);
        $this->rollFoodBank = new RollFoodBank($this->boards, $this->events, new FixedDice($dice), new FoodBankRule());
        $this->playAnimal = new PlayAnimal($this->boards, $this->cards, $this->events);
        $this->playTrait = new PlayTrait($this->boards, $this->cards, $this->events, $this->catalog, new PlacementRule($this->catalog));
        $this->attack = new Attack($this->boards, $this->events, $feeding, $resolver, $attackFlow);
        $this->defend = new Defend($this->boards, $resolver, $attackFlow);
        $this->takeFood = new TakeFood($this->boards, $this->events, $feeding, $food);
        $this->shareFood = new ShareFood($this->boards, $this->events, $food, $feeding);
        $this->zombieMoves = new ZombieMoves($this->boards, $this->cards, $feeding);
        $this->freeActions = new FreeActions(
            $this->boards,
            $this->events,
            $feeding,
            new GrazingAction(),
            new PiracyAction($gate),
            new HibernationAction(),
            $food,
        );
        $this->useFat = new UseFat($this->boards, $this->events, $feeding);
        $this->passFeeding = new PassFeeding($this->boards, $this->events, $feeding, $leaveFeeding);
        $this->runExtinction = new RunExtinction($this->boards, $this->cards, $this->events, new ExtinctionRule());
        $this->dealCards = new DealCards($this->boards, $this->cards, $this->events, new DrawRule());
        $this->finalScore = new FinalScore($this->boards, $this->cards, $this->events, $this->scores, new Scoring());
        $this->liveScore = new UpdateLiveScore($this->boards, $this->cards, $this->scores, new Scoring());
    }

    public function board(): Board
    {
        return $this->boards->load();
    }
}
