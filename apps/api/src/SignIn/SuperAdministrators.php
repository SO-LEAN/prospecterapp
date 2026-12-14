<?php

declare(strict_types=1);

namespace App\SignIn;

use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;

/**
 * The members who validate the sign-ups: the user pool's group `super_administrators` (ADR 0262). They belong to no
 * account's roles. Their access token names the group.
 */
final readonly class SuperAdministrators
{
    public function __construct(private CognitoIdentityProviderClient $cognito, private UserPool $pool)
    {
    }

    public function appoint(string $memberId): void
    {
        $this->cognito->adminAddUserToGroup(['UserPoolId' => $this->pool->id(), 'Username' => $memberId, 'GroupName' => UserPool::SUPER_ADMINISTRATORS]);
    }
}
