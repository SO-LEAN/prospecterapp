<?php

declare(strict_types=1);

namespace App\SignIn;

use Prospecter\Core\Accounts\Domain\Port\SecondFactors;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Cognito keeps a member's second factor: the code of their authenticator app (ADR 0260).
 */
final readonly class CognitoSecondFactors implements SecondFactors
{
    public function __construct(private AuthenticatorApps $authenticatorApps)
    {
    }

    #[\NoDiscard]
    public function isOn(MemberId $member): bool
    {
        return $this->authenticatorApps->isOn($member->value);
    }

    public function reset(MemberId $member): void
    {
        $this->authenticatorApps->turnOff($member->value);
    }
}
