<?php

declare(strict_types=1);

namespace Bga\Games\EvolutionTheOriginofSpecies\Infrastructure\Text;

use Bga\GameFramework\UserException;
use Bga\Games\EvolutionTheOriginofSpecies\Domain\RuleViolation;

/**
 * Turns a domain reason code into a translated error for the player.
 * One literal clienttranslate() per message, so the translation tool can find it.
 */
final class UserMessages
{
    public static function exception(RuleViolation $violation): UserException
    {
        return new UserException(match ($violation->reason) {
            RuleViolation::CARD_NOT_IN_HAND => clienttranslate('This card is not in your hand'),
            RuleViolation::ANIMAL_CANNOT_EAT => clienttranslate('This animal cannot take food now'),
            RuleViolation::MUST_TAKE_FOOD => clienttranslate('You must take food for a hungry animal'),
            RuleViolation::TRAIT_NOT_AVAILABLE => clienttranslate('This side of the card cannot be played yet'),
            RuleViolation::WRONG_ANIMAL => clienttranslate('This trait cannot be played on that animal'),
            RuleViolation::TRAIT_ALREADY_THERE => clienttranslate('The animal already has this trait'),
            RuleViolation::TRAITS_EXCLUDE_EACH_OTHER => clienttranslate('Scavenger and Carnivorous cannot be on the same animal'),
            RuleViolation::FAT_NOT_ALLOWED => clienttranslate('This animal cannot use that much fat'),
            RuleViolation::WRONG_PLACE => clienttranslate('An animal cannot go there'),
            RuleViolation::ATTACK_NOT_ALLOWED => clienttranslate('This attack is not allowed'),
            RuleViolation::ACTION_NOT_ALLOWED => clienttranslate('This trait cannot be used now'),
            RuleViolation::MUST_CLOSE_TURN => clienttranslate('After Piracy you must take food or attack'),
            RuleViolation::PAIR_TRAIT_ALREADY_THERE => clienttranslate('These two animals already share this trait'),
            RuleViolation::PAIR_LOOP => clienttranslate('This would make a loop of Symbiosis, so no animal could eat'),
            RuleViolation::NO_SHARE => clienttranslate('There is no food to share'),
            RuleViolation::NO_ATTACK => clienttranslate('There is no attack to answer'),
            RuleViolation::NOT_DEFENDER => clienttranslate('Only the owner of the attacked animal can answer'),
            RuleViolation::DEFENSE_NOT_ALLOWED => clienttranslate('This defense cannot be used now'),
            RuleViolation::MUST_PLAY_CARD => clienttranslate('You have no animals, so you must play a card before you pass'),
            default => clienttranslate('This move is not allowed'),
        });
    }
}
