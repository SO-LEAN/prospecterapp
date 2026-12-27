<?php

declare(strict_types=1);

namespace App\SignIn;

use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;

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
