<?php

declare(strict_types=1);

namespace App\SignIn;

use Prospecter\Core\PersonalData\Domain\Port\LoginEmails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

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
