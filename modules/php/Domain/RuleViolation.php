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
    public const TRAIT_NOT_AVAILABLE = 'trait_not_available';
    public const WRONG_ANIMAL = 'wrong_animal';
    public const TRAIT_ALREADY_THERE = 'trait_already_there';
    public const TRAITS_EXCLUDE_EACH_OTHER = 'traits_exclude_each_other';
    public const ATTACK_NOT_ALLOWED = 'attack_not_allowed';
    public const WRONG_PLACE = 'wrong_place';
    public const FAT_NOT_ALLOWED = 'fat_not_allowed';
    public const ACTION_NOT_ALLOWED = 'action_not_allowed';
    public const MUST_CLOSE_TURN = 'must_close_turn';
    public const PAIR_TRAIT_ALREADY_THERE = 'pair_trait_already_there';
    public const PAIR_LOOP = 'pair_loop';
    public const NO_SHARE = 'no_share';
    public const NO_ATTACK = 'no_attack';
    public const NOT_DEFENDER = 'not_defender';
    public const DEFENSE_NOT_ALLOWED = 'defense_not_allowed';

    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
