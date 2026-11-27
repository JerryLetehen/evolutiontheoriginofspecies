<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga;

use Closure;

/**
 * Thin access to the BGA database helpers of the Game class, so repositories can run SQL
 * without holding the whole Game object. Only repositories use this.
 */
final class Db
{
    /**
     * @param Closure(string): array $select returns a list of rows
     * @param Closure(string): mixed $execute runs a statement
     */
    public function __construct(
        private readonly Closure $select,
        private readonly Closure $execute,
    ) {
    }

    /** @return list<array<string, string|null>> */
    public function rows(string $sql): array
    {
        return array_values(($this->select)($sql));
    }

    public function exec(string $sql): void
    {
        ($this->execute)($sql);
    }
}
