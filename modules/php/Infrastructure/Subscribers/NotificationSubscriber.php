<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Subscribers;

use Bga\GameFramework\Notify;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\DomainEvent;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\EventSubscriber;
use Closure;

/**
 * Turns domain events into BGA notifications. This is the only place that creates log text,
 * so every message goes through clienttranslate() (docs/spec/08-localization.md).
 * Notification names and arguments are the contract with src/ts/types.d.ts.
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
        $d = $event->data();

        match ($event->name()) {
            'turn_started' => $this->notify->all(
                'turnStarted',
                clienttranslate('Turn ${turn_no} begins. ${player_name} is the first player'),
                [
                    'turn_no' => $d['turn_no'],
                    'first_player_id' => $d['first_player_id'],
                    ...$this->player($d['first_player_id']),
                ],
            ),
            'player_passed' => $this->notify->all(
                'playerPassed',
                $d['auto']
                    ? clienttranslate('${player_name} has no possible move and passes')
                    : clienttranslate('${player_name} passes'),
                [...$this->player($d['player_id']), 'phase' => $d['phase'], 'auto' => $d['auto']],
            ),
            'food_bank_rolled' => $this->notify->all(
                'foodBankRolled',
                clienttranslate('The food bank has ${size} red tokens'),
                ['dice' => $d['dice'], 'bonus' => $d['bonus'], 'size' => $d['size']],
            ),
            'animal_played' => $this->notify->all(
                'animalPlayed',
                clienttranslate('${player_name} plays a new animal'),
                [...$this->player($d['player_id']), 'animal_id' => $d['animal_id']],
            ),
            'food_taken' => $this->notify->all(
                'foodTaken',
                clienttranslate('${player_name} feeds an animal. ${food_bank} red tokens are left'),
                [...$this->player($d['player_id']), 'animal_id' => $d['animal_id'], 'food_bank' => $d['food_bank']],
            ),
            'animal_died' => $this->notify->all(
                'animalDied',
                clienttranslate('An animal of ${player_name} dies of hunger'),
                [...$this->player($d['owner_id']), 'animal_id' => $d['animal_id'], 'reason' => $d['reason']],
            ),
            'cards_dealt' => $this->cardsDealt($d),
            'last_turn_started' => $this->notify->all(
                'lastTurnStarted',
                clienttranslate('The deck is empty. Turn ${turn_no} is the last turn'),
                ['turn_no' => $d['turn_no']],
            ),
            'player_scored' => $this->notify->all(
                'playerScored',
                clienttranslate('${player_name} scores ${score} points'),
                [...$this->player($d['player_id']), 'score' => $d['score'], 'discard_count' => $d['discard_count']],
            ),
            default => null,
        };
    }

    /**
     * Everybody learns how many cards were drawn. Only the drawing player gets the card ids.
     *
     * @param array<string, mixed> $d
     */
    private function cardsDealt(array $d): void
    {
        $message = $d['count'] === 1
            ? clienttranslate('${player_name} draws 1 card')
            : clienttranslate('${player_name} draws ${count} cards');

        $this->notify->all('cardsDealt', $message, [
            ...$this->player($d['player_id']),
            'count' => $d['count'],
            'hand_count' => $d['hand_count'],
            'deck_count' => $d['deck_count'],
            '_private' => [
                $d['player_id'] => [
                    'cards' => array_map(
                        static fn (int $id): array => ['id' => $id, 'type' => 'blank'],
                        $d['card_ids']
                    ),
                ],
            ],
        ]);
    }

    /** @return array{player_id: int, player_name: string} */
    private function player(int $playerId): array
    {
        return ['player_id' => $playerId, 'player_name' => ($this->playerName)($playerId)];
    }
}
