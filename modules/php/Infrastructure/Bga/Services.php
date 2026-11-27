<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga;

use Bga\GameFramework\Db\Globals;
use Bga\GameFramework\Notify;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\NextActor;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\PassPlayer;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\RollFoodBank;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Turn\StartTurn;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Port\BoardRepository;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Rules\FoodBankRule;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Subscribers\NotificationSubscriber;
use Closure;

/**
 * Wiring: builds the object graph once per request. State classes get use cases from here.
 * It is the only place that knows which implementation sits behind each port.
 */
final class Services
{
    public readonly BoardRepository $boards;
    public readonly StartTurn $startTurn;
    public readonly NextActor $nextActor;
    public readonly PassPlayer $passPlayer;
    public readonly RollFoodBank $rollFoodBank;

    /**
     * @param Closure(): list<int> $playerOrder player ids, clockwise
     * @param Closure(int): string $playerName
     */
    public function __construct(
        Globals $globals,
        Notify $notify,
        Closure $playerOrder,
        Closure $playerName,
    ) {
        $this->boards = new BgaBoardRepository($globals, $playerOrder);
        $events = new BgaEventBus([
            new NotificationSubscriber($notify, $playerName),
        ]);

        $this->startTurn = new StartTurn($this->boards, $events);
        $this->nextActor = new NextActor($this->boards);
        $this->passPlayer = new PassPlayer($this->boards, $events);
        $this->rollFoodBank = new RollFoodBank($this->boards, $events, new BgaDice(), new FoodBankRule());
    }
}
