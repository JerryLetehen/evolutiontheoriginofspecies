<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * EvolutionTheOriginofSpecies implementation : © <Your name here> <Your email address here>
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * Game.php
 *
 * Composition root and the BGA entry points (setup, getAllDatas, progression).
 * Game rules live in Domain/ and Application/, not here. See docs/spec/05-architecture.md.
 */
declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies;

use Bga\GameFramework\Components\Deck;
use Bga\GameFramework\UserException;
use Bga\Games\EvolutionTheOriginofSpecies\Application\Snapshot\BoardSnapshot;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\DeckSize;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga\Services;
use Bga\Games\EvolutionTheOriginofSpecies\States\NewTurn;

class Game extends \Bga\GameFramework\Table
{
    /** Cards of every kind. Locations: deck, hand, animal, trait, discard (docs/spec/05-architecture.md). */
    public Deck $cards;

    public Services $services;

    public function __construct()
    {
        parent::__construct();

        $this->cards = $this->bga->deckFactory->createDeck('card');

        $this->services = new Services(
            $this->bga->globals,
            $this->bga->notify,
            fn (): array => $this->playerIdsClockwise(),
            fn (int $playerId): string => $this->getPlayerNameById($playerId),
        );
    }

    /**
     * Player ids in seat order, clockwise.
     *
     * @return list<int>
     */
    public function playerIdsClockwise(): array
    {
        $infos = $this->loadPlayersBasicInfos();
        uasort($infos, static fn (array $a, array $b): int => (int) $a['player_no'] <=> (int) $b['player_no']);

        return array_map('intval', array_keys($infos));
    }

    /**
     * Game progression, 0 to 100. Slice 0 has no real measure yet.
     * Slice 1 will use the share of the deck already dealt (docs/spec/02-game-loop.md).
     */
    public function getGameProgression(): int
    {
        return 0;
    }

    /**
     * Migrate database. Nothing to do until the game is published on BGA.
     *
     * @param int $from_version
     */
    public function upgradeTableDb($from_version)
    {
    }

    /**
     * Everything the current player may see. Called at game start and on every page refresh.
     * Never return hidden information (other hands, the order of the deck).
     */
    protected function getAllDatas(int $currentPlayerId): array
    {
        $result = [];

        $result['players'] = $this->getCollectionFromDb(
            "SELECT `player_id` AS `id`, `player_score` AS `score` FROM `player`"
        );

        $result['board'] = BoardSnapshot::of($this->services->boards->load());

        $result['hand'] = array_values(array_map(
            static fn (array $card): array => ['id' => (int) $card['id'], 'type' => $card['type']],
            $this->cards->getCardsInLocation('hand', $currentPlayerId)
        ));

        $handCounts = [];
        foreach ($this->playerIdsClockwise() as $playerId) {
            $handCounts[$playerId] = (int) $this->cards->countCardInLocation('hand', $playerId);
        }
        $result['handCounts'] = $handCounts;
        $result['deckCount'] = (int) $this->cards->countCardInLocation('deck');

        return $result;
    }

    /**
     * Called once, when a new game starts.
     */
    protected function setupNewGame($players, $options = [])
    {
        $gameinfos = $this->getGameinfos();
        $defaultColors = $gameinfos['player_colors'];

        $queryValues = [];
        foreach ($players as $playerId => $player) {
            $queryValues[] = vsprintf("(%s, '%s', '%s')", [
                $playerId,
                array_shift($defaultColors),
                addslashes($player['player_name']),
            ]);
        }

        static::DbQuery(
            sprintf(
                "INSERT INTO `player` (`player_id`, `player_color`, `player_name`) VALUES %s",
                implode(',', $queryValues)
            )
        );

        $this->reattributeColorsBasedOnPreferences($players, $gameinfos['player_colors']);
        $this->reloadPlayersBasicInfos();

        // Statistics (stats.jsonc). Initialize every one of them.
        $this->bga->tableStats->init('turns_played', 0);
        $this->bga->playerStats->init(
            ['animals_played', 'traits_played', 'animals_eaten', 'animals_lost', 'food_taken'],
            0
        );

        // Slice 0 deck: only blank cards. Real cards arrive with their slices (docs/spec/12-implementation-plan.md).
        $playerIds = array_keys($players);
        $this->cards->createCards(
            [['type' => 'blank', 'type_arg' => 0, 'nbr' => DeckSize::forPlayers(count($playerIds))]],
            'deck'
        );
        $this->cards->shuffle('deck');
        foreach ($playerIds as $playerId) {
            $this->cards->pickCards(6, 'deck', $playerId);
        }

        // BGA picks the first player.
        $this->activeNextPlayer();
        $firstPlayerId = (int) $this->getActivePlayerId();

        $this->services->boards->save(new Board($this->playerIdsClockwise(), firstPlayerId: $firstPlayerId));

        return NewTurn::class;
    }

    /*
     * Debug functions. Run them from the Debug button on the right of the BGA top bar in Studio.
     */

    /** Jump to any state by id, for example 42 for AttackResponse. */
    public function debug_goToState(int $state = 10): void
    {
        $this->gamestate->jumpToState($state);
    }

    /** Hands the turn to another player in AttackResponse. Proves that the active player can change. */
    public function debug_enterAttackResponse(int $defenderId): void
    {
        $this->gamestate->changeActivePlayer($defenderId);
        $this->gamestate->jumpToState(42); // AttackResponse
    }

    /** Checks that the Deck component keeps our longest card id (32 characters). */
    public function debug_checkLongCardId(): void
    {
        $longId = 'hibernation_ability__carnivorous';
        $this->cards->createCards([['type' => $longId, 'type_arg' => 0, 'nbr' => 1]], 'debug');
        $card = array_values($this->cards->getCardsInLocation('debug'))[0] ?? null;
        $stored = $card['type'] ?? '(none)';
        throw new UserException(
            $stored === $longId ? "Long card id OK: $stored" : "Long card id BROKEN, stored: $stored"
        );
    }
}
