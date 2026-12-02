<?php

declare(strict_types=1);

// Domain and Application code never touch the BGA framework, so no framework stubs are needed here.
// If a test ever loads a class that extends a BGA class, add a small stub under tests/stubs
// (docs: PHP unit testing in the bga-studio skill).
require_once __DIR__ . '/../vendor/autoload.php';

// BGA marks strings for translation with clienttranslate(); it returns the string unchanged.
// LocalizationTest calls Infrastructure/Text classes that use it.
if (!function_exists('clienttranslate')) {
    function clienttranslate(string $text): string
    {
        return $text;
    }
}
