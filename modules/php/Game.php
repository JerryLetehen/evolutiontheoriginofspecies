<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * EvolutionTheOriginofSpecies implementation : © Ruslan Dudnikov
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
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\DeckBuilder;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\DeckSize;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga\BgaCardZones;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga\Db;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga\Services;
use Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text\CardArtLocale;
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
            $this->bga,
            $this->cards,
            new Db(
                fn (string $sql): array => $this->getObjectListFromDB($sql),
                fn (string $sql): mixed => $this->DbQuery($sql),
            ),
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

    /** Game progression, 0 to 100: the share of the deck already dealt (docs/spec/02-game-loop.md). */
    public function getGameProgression(): int
    {
        $start = DeckSize::forPlayers($this->getPlayersNumber());
        $left = $this->services->cards->deckCount();

        return max(0, min(100, (int) round(100 * (1 - $left / $start))));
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

        $result['board'] = BoardSnapshot::of($this->services->boards->load(), $this->services->catalog);

        $result['hand'] = array_values(array_map(
            static fn (array $card): array => ['id' => (int) $card['id'], 'type' => $card['type']],
            $this->cards->getCardsInLocation(BgaCardZones::HAND, $currentPlayerId)
        ));

        $zones = $this->services->cards;
        $handCounts = [];
        $discardCounts = [];
        foreach ($this->playerIdsClockwise() as $playerId) {
            $handCounts[$playerId] = $zones->handCount($playerId);
            $discardCounts[$playerId] = $zones->discardCount($playerId);
        }
        $result['handCounts'] = $handCounts;
        $result['discardCounts'] = $discardCounts;
        $result['deckCount'] = $zones->deckCount();

        // Static card data, so the client draws the right art and buttons without copying rules.
        $catalog = $this->services->catalog;
        $cardTypes = [];
        foreach ($catalog->allCards() as $card) {
            $cardTypes[$card->id] = [
                'top' => $card->top,
                'bottom' => $card->bottom,
                'topPlayable' => $catalog->playableTrait($card->id, Face::Top) !== null,
                'bottomPlayable' => $catalog->playableTrait($card->id, Face::Bottom) !== null,
                // A directed pairwise trait (Symbiosis): the first animal picked is the start of the arrow.
                'topDirected' => $card->top !== null && $catalog->trait($card->top)->directed,
                'bottomDirected' => $card->bottom !== null && $catalog->trait($card->bottom)->directed,
            ];
        }
        $result['cardTypes'] = $cardTypes;
        // Table language for card art comes with the language dependent games API (open-questions.md, item 24).
        $result['cardArtLocale'] = CardArtLocale::pick(null);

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

        // The full deck: 84 cards, or 168 for 5-8 players (docs/spec/07-cards.md).
        $playerIds = array_keys($players);
        $deck = (new DeckBuilder($this->services->catalog))->build(count($playerIds));
        $this->cards->createCards(
            array_map(
                static fn (string $type, int $count): array => ['type' => $type, 'type_arg' => 0, 'nbr' => $count],
                array_keys($deck),
                array_values($deck)
            ),
            BgaCardZones::DECK
        );
        $this->cards->shuffle(BgaCardZones::DECK);
        foreach ($playerIds as $playerId) {
            $this->cards->pickCards(6, BgaCardZones::DECK, $playerId);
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

    /**
     * Removes cards from the deck so the end of the game comes fast. Keeps $keep cards.
     * The removed cards go to a location no rule reads, so counts stay honest.
     */
    public function debug_drainDeck(int $keep = 4): void
    {
        $deck = array_values($this->cards->getCardsInLocation(BgaCardZones::DECK));
        $remove = array_slice($deck, 0, max(0, count($deck) - $keep));
        if ($remove !== []) {
            $this->cards->moveCards(array_map(static fn (array $c): int => (int) $c['id'], $remove), 'debug_removed');
        }
        // Not an exception: an exception would roll the change back. Debug text is not translated.
        $this->bga->notify->all('debugMessage', 'Debug: the deck now has ${count} cards. Reload the page.', [
            'count' => $this->services->cards->deckCount(),
        ]);
    }

    /**
     * Puts a card of the given design into a player's hand, taken from the deck (or a new copy if none
     * is left there). For example: debug_giveCard('poisonous__carnivorous', <your player id>).
     */
    public function debug_giveCard(string $cardType, int $playerId): void
    {
        $this->services->catalog->card($cardType);
        $card = array_values($this->cards->getCardsOfTypeInLocation($cardType, null, BgaCardZones::DECK))[0] ?? null;
        if ($card === null) {
            $this->cards->createCards([['type' => $cardType, 'type_arg' => 0, 'nbr' => 1]], 'debug_created');
            $card = array_values($this->cards->getCardsInLocation('debug_created'))[0];
        }
        $this->cards->moveCard((int) $card['id'], BgaCardZones::HAND, $playerId);
        $this->bga->notify->all('debugMessage', 'Debug: card given. Reload the page.', []);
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
