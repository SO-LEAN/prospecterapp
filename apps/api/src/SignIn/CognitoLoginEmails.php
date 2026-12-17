<?php

declare(strict_types=1);

namespace App\SignIn;

use Prospecter\Core\PersonalData\Domain\Port\LoginEmails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The email a member signs in with, as Cognito keeps it under their member id (ADR 0032, amended).
 */
final readonly class CognitoLoginEmails implements LoginEmails
{
    public function __construct(private Credentials $credentials)
    {
    }

    public function of(MemberId $member): ?Email
    {
        return Email::orNone($this->credentials->loginEmailIfAnyOf($member->value));
    }
}
