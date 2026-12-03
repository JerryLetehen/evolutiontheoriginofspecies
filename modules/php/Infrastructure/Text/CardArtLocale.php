<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text;

/** @see docs/spec/08-localization.md */
final class CardArtLocale
{
    public const FALLBACK = 'en';

    public const AVAILABLE = ['en'];

    public static function pick(?string $wanted): string
    {
        return $wanted !== null && in_array($wanted, self::AVAILABLE, true) ? $wanted : self::FALLBACK;
    }
}
