<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text;

/**
 * Which language of card art the table uses (docs/spec/08-localization.md, Card faces).
 * Art lives in img/cards/<locale>/<card id>.png. A locale is listed here only when its folder holds
 * every card (CardArtTest checks this), so there is no per-card fallback at run time.
 * Unknown or missing locale: English.
 */
final class CardArtLocale
{
    public const FALLBACK = 'en';

    /** Locales with a full set of card art. Add a locale here after its folder is complete. */
    public const AVAILABLE = ['en'];

    public static function pick(?string $wanted): string
    {
        return $wanted !== null && in_array($wanted, self::AVAILABLE, true) ? $wanted : self::FALLBACK;
    }
}
