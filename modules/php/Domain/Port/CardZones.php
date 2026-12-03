<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain\Port;

interface CardZones
{
    /** @return list<int> */
    public function hand(int $playerId): array;

    public function handCount(int $playerId): int;

    public function cardType(int $cardId): string;

    public function toTrait(int $cardId, int $animalId): void;

    public function deckCount(): int;

    public function drawOne(int $playerId): ?int;

    public function toAnimal(int $cardId, int $playerId): void;

    /** @param list<int> $cardIds */
    public function discard(array $cardIds, int $ownerId): void;

    public function discardCount(int $playerId): int;
}
