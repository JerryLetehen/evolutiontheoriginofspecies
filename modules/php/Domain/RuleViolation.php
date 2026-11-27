<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Domain;

use DomainException;

/**
 * A player tried a move the rules do not allow. Carries a stable reason code, never player text.
 * The BGA adapter turns the code into a translated message (Infrastructure/Text/UserMessages).
 */
final class RuleViolation extends DomainException
{
    public const CARD_NOT_IN_HAND = 'card_not_in_hand';
    public const ANIMAL_CANNOT_EAT = 'animal_cannot_eat';
    public const MUST_TAKE_FOOD = 'must_take_food';
    public const MUST_PLAY_CARD = 'must_play_card';

    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
