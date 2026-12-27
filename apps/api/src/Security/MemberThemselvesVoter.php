<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Grants an intent to a member acting as themselves, and refuses it to the super administrator in their place, where
 * Cognito would carry it out with the super administrator's own access token (ADR 0262).
 *
 * @extends Voter<string, mixed>
 */
final class MemberThemselvesVoter extends Voter
{
    public const string THEMSELVES = 'IS_THE_MEMBER_THEMSELVES';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::THEMSELVES === $attribute;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return !$token instanceof SwitchUserToken;
    }
}
