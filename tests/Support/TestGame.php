<?php

declare(strict_types=1);

namespace Tests\Support;

use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\ActionAvailability;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\DealCards;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\FinalScore;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\NextActor;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\PassDevelopment;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\PassPlayer;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\PlayAnimal;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\RollFoodBank;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\RunExtinction;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\StartTurn;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\TakeFood;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\DevelopmentRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\DrawRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\ExtinctionRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FeedingOptions;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FoodBankRule;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\Scoring;

/**
 * The same wiring as Infrastructure/Bga/Services, with in-memory fakes for every port.
 * Tests drive a whole game through the use cases with it, without BGA.
 */
final class TestGame
{
    public readonly InMemoryBoardRepository $boards;
    public readonly RecordingEventBus $events;
    public readonly RecordingScoreBoard $scores;
    public readonly StartTurn $startTurn;
    public readonly NextActor $nextActor;
    public readonly PassPlayer $passPlayer;
    public readonly PassDevelopment $passDevelopment;
    public readonly RollFoodBank $rollFoodBank;
    public readonly PlayAnimal $playAnimal;
    public readonly TakeFood $takeFood;
    public readonly RunExtinction $runExtinction;
    public readonly DealCards $dealCards;
    public readonly FinalScore $finalScore;

    /** @param list<int> $dice */
    public function __construct(
        Board $board,
        public readonly InMemoryCardZones $cards,
        array $dice = [],
    ) {
        $this->boards = new InMemoryBoardRepository($board);
        $this->events = new RecordingEventBus();
        $this->scores = new RecordingScoreBoard();
        $feeding = new FeedingOptions();

        $this->startTurn = new StartTurn($this->boards, $this->events);
        $this->nextActor = new NextActor($this->boards, $this->events, new ActionAvailability($this->cards, $feeding));
        $this->passPlayer = new PassPlayer($this->boards, $this->events);
        $this->passDevelopment = new PassDevelopment($this->boards, $this->cards, new DevelopmentRule(), $this->passPlayer);
        $this->rollFoodBank = new RollFoodBank($this->boards, $this->events, new FixedDice($dice), new FoodBankRule());
        $this->playAnimal = new PlayAnimal($this->boards, $this->cards, $this->events);
        $this->takeFood = new TakeFood($this->boards, $this->events, $feeding);
        $this->runExtinction = new RunExtinction($this->boards, $this->cards, $this->events, new ExtinctionRule());
        $this->dealCards = new DealCards($this->boards, $this->cards, $this->events, new DrawRule());
        $this->finalScore = new FinalScore($this->boards, $this->cards, $this->events, $this->scores, new Scoring());
    }

    public function board(): Board
    {
        return $this->boards->load();
    }
}
