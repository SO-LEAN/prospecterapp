<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Shared\Typed;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * A person signs their organization up alone, then confirms their email with the code Cognito sends. The user pool
 * of MiniStack keeps them for real (ADR 0052).
 */
#[Group('api')]
class SignUpApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testThePoolLetsAPersonSignUpAndVerifiesTheirEmailWithACode(): void
    {
        $pool = Typed::document($this->cognito()->describeUserPool(['UserPoolId' => self::service(UserPool::class)->id()])['UserPool']);

        $this->assertFalse(self::valueAt($pool, 'AdminCreateUserConfig', 'AllowAdminCreateUserOnly'));
        $this->assertSame(['email'], $pool['AutoVerifiedAttributes']);
    }

    public function testOnlyTheApiSignsUpThroughItsOwnClientWhoseSecretItAloneKnows(): void
    {
        $pool = self::service(UserPool::class);

        $client = Typed::document($this->cognito()->describeUserPoolClient(['UserPoolId' => $pool->id(), 'ClientId' => $pool->signUpClientId()])['UserPoolClient']);

        $this->assertSame(UserPool::SIGN_UP_CLIENT_NAME, $client['ClientName']);
        $this->assertSame($pool->signUpClientSecret(), $client['ClientSecret']);
        $this->assertSame([], $client['ExplicitAuthFlows'] ?? []);
    }

    private function cognito(): CognitoIdentityProviderClient
    {
        return self::service(CognitoIdentityProviderClient::class);
    }
}
