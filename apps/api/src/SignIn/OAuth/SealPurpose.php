<?php

declare(strict_types=1);

namespace App\SignIn\OAuth;

/**
 * A sign-in seal lasts as long as a sign-in on Cognito. An authorization-code seal lasts as long as an authorization
 * code (ADR 0157).
 */
enum SealPurpose: string
{
    case SignIn = 'sign-in';
    case AuthorizationCode = 'authorization-code';

    public function lifetime(): string
    {
        return match ($this) {
            self::SignIn => '+15 minutes',
            self::AuthorizationCode => '+5 minutes',
        };
    }
}
