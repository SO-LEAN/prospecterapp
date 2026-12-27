<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\Exception\AuthenticationException;

/**
 * The access token names a person whose sign-up the super administrator refused: they are no member, and the API tells
 * them their sign-up is refused (ADR 0262).
 */
final class SignUpRefused extends AuthenticationException
{
    /** The refusal's name, for the client to word in its language (ADR 0073). */
    public const string REASON = 'signUpRefused';

    public function getMessageKey(): string
    {
        return 'The sign-up is refused.';
    }
}
