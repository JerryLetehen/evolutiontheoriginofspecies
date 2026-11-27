<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Subscribers;

use Bga\GameFramework\Notify;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\DomainEvent;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\EventSubscriber;
use Closure;

/**
 * Turns domain events into BGA notifications. This is the only place that creates player text,
 * so every message goes through clienttranslate() (docs/spec/08-localization.md).
 */
final class NotificationSubscriber implements EventSubscriber
{
    /** @param Closure(int): string $playerName */
    public function __construct(
        private readonly Notify $notify,
        private readonly Closure $playerName,
    ) {
    }

    public function handle(DomainEvent $event): void
    {
        $data = $event->data();

        match ($event->name()) {
            'turn_started' => $this->notify->all(
                'turnStarted',
                clienttranslate('Turn ${turn_no} begins. ${player_name} is the first player'),
                [
                    'turn_no' => $data['turn_no'],
                    'first_player_id' => $data['first_player_id'],
                    'player_id' => $data['first_player_id'],
                    'player_name' => ($this->playerName)($data['first_player_id']),
                ],
            ),
            'player_passed' => $this->notify->all(
                'playerPassed',
                clienttranslate('${player_name} passes'),
                [
                    'player_id' => $data['player_id'],
                    'player_name' => ($this->playerName)($data['player_id']),
                    'phase' => $data['phase'],
                ],
            ),
            'food_bank_rolled' => $this->notify->all(
                'foodBankRolled',
                clienttranslate('The food bank has ${size} red tokens'),
                [
                    'dice' => $data['dice'],
                    'bonus' => $data['bonus'],
                    'size' => $data['size'],
                ],
            ),
            default => null,
        };
    }
}
