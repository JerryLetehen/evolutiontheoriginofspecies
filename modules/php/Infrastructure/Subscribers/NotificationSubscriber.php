<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Subscribers;

use Bga\GameFramework\Notify;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\DomainEvent;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Event\EventSubscriber;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text\TraitNames;
use Closure;

/** @see docs/spec/08-localization.md */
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
                    'resting_card_ids' => $d['resting_card_ids'],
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
                [...$this->player($d['player_id']), 'animal_id' => $d['animal_id'], 'position' => $d['position']],
            ),
            'food_taken' => $this->notify->all(
                'foodTaken',
                $d['to_fat']
                    ? clienttranslate('${player_name} stores a red token as fat. ${food_bank} red tokens are left')
                    : clienttranslate('${player_name} feeds an animal. ${food_bank} red tokens are left'),
                [
                    ...$this->player($d['player_id']),
                    'animal_id' => $d['animal_id'],
                    'food_bank' => $d['food_bank'],
                    'to_fat' => $d['to_fat'],
                ],
            ),
            'fat_used' => $this->notify->all(
                'fatUsed',
                $d['auto']
                    ? clienttranslate('An animal of ${player_name} eats its fat (${count})')
                    : clienttranslate('${player_name} uses ${count} fat of an animal'),
                [...$this->player($d['player_id']), 'animal_id' => $d['animal_id'], 'count' => $d['count'], 'auto' => $d['auto']],
            ),
            'trait_played' => $this->notify->all(
                'traitPlayed',
                clienttranslate('${player_name} plays ${trait_name} on an animal'),
                [
                    ...$this->player($d['player_id']),
                    'animal_id' => $d['animal_id'],
                    'card_id' => $d['card_id'],
                    'card_type' => $d['card_type'],
                    'trait_id' => $d['trait_id'],
                    'face' => $d['face'],
                    'food_need' => $d['food_need'],
                    'trait_name' => TraitNames::name($d['trait_id']),
                    'i18n' => ['trait_name'],
                ],
            ),
            'pair_trait_played' => $this->notify->all(
                'pairTraitPlayed',
                clienttranslate('${player_name} plays ${trait_name} on two animals'),
                [
                    ...$this->player($d['player_id']),
                    'card_id' => $d['card_id'],
                    'card_type' => $d['card_type'],
                    'trait_id' => $d['trait_id'],
                    'face' => $d['face'],
                    'animal_a' => $d['animal_a'],
                    'animal_b' => $d['animal_b'],
                    'directed' => $d['directed'],
                    'trait_name' => TraitNames::name($d['trait_id']),
                    'i18n' => ['trait_name'],
                ],
            ),
            'food_shared' => $this->notify->all(
                'foodShared',
                $d['red']
                    ? ($d['to_fat']
                        ? clienttranslate('${trait_name}: an animal of ${player_name} takes a red token and stores it as fat. ${food_bank} red tokens are left')
                        : clienttranslate('${trait_name}: an animal of ${player_name} takes a red token. ${food_bank} red tokens are left'))
                    : ($d['to_fat']
                        ? clienttranslate('${trait_name}: an animal of ${player_name} gets a blue token and stores it as fat')
                        : clienttranslate('${trait_name}: an animal of ${player_name} gets a blue token')),
                [
                    ...$this->player($d['owner_id']),
                    'animal_id' => $d['animal_id'],
                    'from_animal_id' => $d['from_animal_id'],
                    'link_card_id' => $d['link_card_id'],
                    'trait_id' => $d['trait_id'],
                    'red' => $d['red'],
                    'to_fat' => $d['to_fat'],
                    'food_bank' => $d['food_bank'],
                    'trait_name' => TraitNames::name($d['trait_id']),
                    'i18n' => ['trait_name'],
                ],
            ),
            'attack_started' => $this->notify->all(
                'attackStarted',
                clienttranslate('A Carnivorous of ${player_name} attacks an animal of ${player_name2}'),
                [
                    ...$this->player($d['attacker_owner_id']),
                    'player_name2' => ($this->playerName)($d['target_owner_id']),
                    'attacker_id' => $d['attacker_id'],
                    'target_id' => $d['target_id'],
                    'target_owner_id' => $d['target_owner_id'],
                ],
            ),
            'defense_used' => $this->defenseUsed($d),
            'food_destroyed' => $this->notify->all(
                'foodDestroyed',
                clienttranslate('Grazing: an animal of ${player_name} destroys a red token. ${food_bank} red tokens are left'),
                [...$this->player($d['player_id']), 'animal_id' => $d['animal_id'], 'card_id' => $d['card_id'], 'food_bank' => $d['food_bank']],
            ),
            'token_stolen' => $this->notify->all(
                'tokenStolen',
                match ($d['outcome']) {
                    'fat' => clienttranslate('Piracy: an animal of ${player_name} steals a token from an animal of ${player_name2} and stores it as fat'),
                    'lost' => clienttranslate('Piracy: an animal of ${player_name} steals a token from an animal of ${player_name2}, but cannot eat it'),
                    default => clienttranslate('Piracy: an animal of ${player_name} steals a token from an animal of ${player_name2}'),
                },
                [
                    ...$this->player($d['player_id']),
                    'player_name2' => ($this->playerName)($d['victim_owner_id']),
                    'pirate_id' => $d['pirate_id'],
                    'card_id' => $d['card_id'],
                    'victim_id' => $d['victim_id'],
                    'red' => $d['red'],
                    'outcome' => $d['outcome'],
                ],
            ),
            'traits_recovered' => $this->notify->all('traitsRecovered', '', ['player_id' => $d['player_id'], 'card_ids' => $d['card_ids']]),
            'animal_hibernated' => $this->notify->all(
                'animalHibernated',
                clienttranslate('Hibernation: an animal of ${player_name} sleeps and counts as fed this turn'),
                [...$this->player($d['player_id']), 'animal_id' => $d['animal_id'], 'card_id' => $d['card_id']],
            ),
            'animal_eaten' => $this->notify->all(
                'animalEaten',
                $d['fat_gained'] > 0
                    ? clienttranslate('A Carnivorous of ${player_name} eats an animal of ${player_name2} and stores ${fat_gained} as fat')
                    : clienttranslate('A Carnivorous of ${player_name} eats an animal of ${player_name2}'),
                [
                    ...$this->player($d['attacker_owner_id']),
                    'player_name2' => ($this->playerName)($d['victim_owner_id']),
                    'attacker_id' => $d['attacker_id'],
                    'victim_id' => $d['victim_id'],
                    'victim_owner_id' => $d['victim_owner_id'],
                    'blue_gained' => $d['blue_gained'],
                    'fat_gained' => $d['fat_gained'],
                    'blue_lost' => $d['blue_lost'],
                ],
            ),
            'attacker_poisoned' => $this->notify->all(
                'attackerPoisoned',
                clienttranslate('The animal was Poisonous. The Carnivorous of ${player_name} will die in the extinction phase'),
                [...$this->player($d['owner_id']), 'animal_id' => $d['animal_id']],
            ),
            'scavenger_fed' => $this->notify->all(
                'scavengerFed',
                $d['to_fat']
                    ? clienttranslate('A Scavenger of ${player_name} gets a blue token and stores it as fat')
                    : clienttranslate('A Scavenger of ${player_name} gets a blue token'),
                [...$this->player($d['owner_id']), 'animal_id' => $d['animal_id'], 'to_fat' => $d['to_fat']],
            ),
            // One `animal_died` event per animal has no notification: the whole extinction is one `extinction` event.
            'extinction' => $this->extinction($d),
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
     * The client removes all animals in one motion (`animalsDied`, no log text). The log gets one line
     * per player and cause (`extinctionLog`, no client handler).
     *
     * @param array<string, mixed> $d
     */
    private function extinction(array $d): void
    {
        $this->notify->all('animalsDied', '', ['animals' => $d['animals']]);

        /** @var array<int, array<string, int>> $counts */
        $counts = [];
        foreach ($d['animals'] as $animal) {
            $counts[$animal['owner_id']][$animal['reason']] = ($counts[$animal['owner_id']][$animal['reason']] ?? 0) + 1;
        }
        foreach ($counts as $ownerId => $byReason) {
            foreach ($byReason as $reason => $count) {
                $poison = $reason === 'poisoned';
                $message = $count === 1
                    ? ($poison
                        ? clienttranslate('An animal of ${player_name} dies of poison')
                        : clienttranslate('An animal of ${player_name} dies of hunger'))
                    : ($poison
                        ? clienttranslate('${count} animals of ${player_name} die of poison')
                        : clienttranslate('${count} animals of ${player_name} die of hunger'));
                $this->notify->all('extinctionLog', $message, [...$this->player($ownerId), 'count' => $count, 'reason' => $reason]);
            }
        }
    }

    /** @param array<string, mixed> $d */
    private function cardsDealt(array $d): void
    {
        // No log text on purpose: BGA holds every notification with a text for at least 500 ms, so the deals
        // of 8 players would start 4 s apart. Without text they start together (docs/spec/12, slice 15).
        $this->notify->all('cardsDealt', '', [
            ...$this->player($d['player_id']),
            'count' => $d['count'],
            'hand_count' => $d['hand_count'],
            'deck_count' => $d['deck_count'],
            '_private' => [
                $d['player_id'] => ['cards' => $d['cards']],
            ],
        ]);
    }

    /** @param array<string, mixed> $d */
    private function defenseUsed(array $d): void
    {
        $message = match ($d['result']) {
            'escaped' => $d['roll'] > 0
                ? clienttranslate('${trait_name}: an animal of ${player_name} rolls ${roll} and escapes')
                : clienttranslate('${trait_name}: an animal of ${player_name} escapes'),
            'failed' => $d['roll'] > 0
                ? clienttranslate('${trait_name}: an animal of ${player_name} rolls ${roll} and does not escape')
                : clienttranslate('${trait_name}: it does not help the animal of ${player_name}'),
            'redirected' => clienttranslate('${trait_name}: ${player_name} sends the attack to another animal'),
            'trait_dropped' => clienttranslate('${trait_name}: an animal of ${player_name} drops ${dropped_name} and survives'),
            default => clienttranslate('${trait_name}: an animal of ${player_name} defends itself'),
        };

        $this->notify->all('defenseUsed', $message, [
            ...$this->player($d['owner_id']),
            'trait_id' => $d['trait_id'],
            'trait_name' => TraitNames::name($d['trait_id']),
            'dropped_name' => $d['dropped_trait_id'] === '' ? '' : TraitNames::name($d['dropped_trait_id']),
            'i18n' => ['trait_name', 'dropped_name'],
            'result' => $d['result'],
            'roll' => $d['roll'],
            'card_id' => $d['card_id'],
            'card_used' => $d['card_used'],
            'animal_id' => $d['animal_id'],
            'food_need' => $d['food_need'],
            'new_target_id' => $d['new_target_id'],
            'dropped_card_id' => $d['dropped_card_id'],
            'attacker_id' => $d['attacker_id'],
            'blue_gained' => $d['blue_gained'],
            'fat_gained' => $d['fat_gained'],
            'blue_lost' => $d['blue_lost'],
        ]);
    }

    /** @return array{player_id: int, player_name: string} */
    private function player(int $playerId): array
    {
        return ['player_id' => $playerId, 'player_name' => ($this->playerName)($playerId)];
    }
}
