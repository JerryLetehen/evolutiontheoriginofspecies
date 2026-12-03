<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Bga;

use Closure;

final class Db
{
    /**
     * @param Closure(string): array $select
     * @param Closure(string): mixed $execute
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
