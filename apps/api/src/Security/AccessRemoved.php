<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\Exception\AuthenticationException;

/**
 * The access token names a member whom an administrator removed from the account: they no longer sign in, and the API
 * tells them their access was removed (ADR 0075).
 */
final class AccessRemoved extends AuthenticationException
{
    /** The refusal's name, as the core names it, for the client to word in its language (ADR 0073). */
    public const string REASON = 'removedMember';

    public function getMessageKey(): string
    {
        return 'The member was removed from the account.';
    }
}
