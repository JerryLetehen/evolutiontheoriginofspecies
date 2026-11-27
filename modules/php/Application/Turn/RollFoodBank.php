<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Application\Turn;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\FoodBankRolled;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\Dice;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\EventBus;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FoodBankRule;

/** RollFoodBank state: roll the dice, fill the bank, open the feeding phase. */
final class RollFoodBank
{
    public function __construct(
        private readonly BoardRepository $boards,
        private readonly EventBus $events,
        private readonly Dice $dice,
        private readonly FoodBankRule $rule,
    ) {
    }

    public function run(): void
    {
        $board = $this->boards->load();
        $roll = $this->rule->roll($board->playerCount(), $this->dice);
        $board->foodBank = $roll->size();
        $board->beginPhase();
        $this->boards->save($board);
        $this->events->publish(new FoodBankRolled($roll->dice, $roll->bonus, $roll->size()));
    }
}
