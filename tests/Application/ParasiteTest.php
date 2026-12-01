<?php

declare(strict_types=1);

namespace Tests\Application;

use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Animal;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Board\Board;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\Card\Face;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryCardZones;
use Tests\Support\TestGame;

/** Slice 8: Parasite (docs/spec/03-traits.md, open-questions.md item 37). */
final class ParasiteTest extends TestCase
{
    private function game(): TestGame
    {
        $cards = new InMemoryCardZones([]);
        $cards->hands[11] = [70];
        $cards->types[70] = 'parasite__fat_tissue';

        return new TestGame(new Board([11, 22], animals: [new Animal(1, 11, 1), new Animal(2, 22, 1)]), $cards);
    }

    public function testParasiteGoesOnlyOnAnOpponentsAnimal(): void
    {
        $game = $this->game();

        self::assertSame([70 => ['top' => [2], 'bottom' => [1]]], $game->playTrait->options(11), 'Fat Tissue (bottom) on own');
    }

    public function testParasiteOnOwnAnimalIsRefused(): void
    {
        $game = $this->game();

        $this->expectExceptionObject(new RuleViolation(RuleViolation::WRONG_ANIMAL));
        $game->playTrait->run(11, 70, 1, Face::Top);
    }

    public function testParasiteAddsTwoFoodNeedToTheCarrier(): void
    {
        $game = $this->game();

        $game->playTrait->run(11, 70, 2, Face::Top);

        $carrier = $game->board()->animal(2);
        self::assertSame(22, $carrier->ownerId);
        self::assertSame(3, $carrier->foodNeed());
        self::assertSame(3, $game->events->events[0]->data()['food_need']);
    }

    public function testParasitePointsGoToTheCarriersOwner(): void
    {
        $game = $this->game();
        $game->playTrait->run(11, 70, 2, Face::Top);

        $game->finalScore->run();

        self::assertSame(2, $game->scores->scores[11][0], 'the player who played it gets nothing');
        self::assertSame(2 + 1 + 2, $game->scores->scores[22][0], 'item 37a');
    }
}
