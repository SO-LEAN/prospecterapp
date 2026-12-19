<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;
use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * In a member's place, the super administrator recovers the member's sign-in: they set a new password, turn the
 * authenticator app off and sign the member out everywhere, through the API's admin calls on the member's user. The
 * member themselves does these on the user pool, with their own token (ADR 0232, 0262, amended).
 */
#[Group('api')]
class SignInInAMembersPlaceApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testTheSuperAdministratorSetsANewPasswordInAMembersPlace(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->inThePlaceOf('member');

        $this->requestJson('PUT', '/api/me/sign-in/password', ['password' => 'a long new password']);

        $this->assertResponseStatusCodeSame(204);
        $this->assertTrue($this->signsInWith($member.'@another.test', 'a long new password'));
    }

    public function testANewPasswordFollowsTheUserPoolsPolicy(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->inThePlaceOf('member');

        $problem = $this->requestJson('PUT', '/api/me/sign-in/password', ['password' => 'short']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['password'], $this->violatedFields($problem));
        $this->assertFalse($this->signsInWith($member.'@another.test', 'short'));
    }

    public function testTheMemberThemselvesChangesTheirPasswordOnTheUserPoolOnly(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->login('member');

        $problem = $this->requestJson('PUT', '/api/me/sign-in/password', ['password' => 'a long new password']);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
        $this->assertFalse($this->signsInWith($member.'@another.test', 'a long new password'));
    }

    public function testTheSuperAdministratorAsThemselvesSetsNoPasswordThroughTheApi(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $problem = $this->requestJson('PUT', '/api/me/sign-in/password', ['password' => 'a long new password']);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
    }

    private function inThePlaceOf(string $reference): void
    {
        $this->client->setServerParameter('HTTP_X_SWITCH_USER', $this->memberIdOf($reference));
    }

    private function signsInWith(string $loginEmail, string $password): bool
    {
        $pool = self::service(UserPool::class);

        try {
            self::service(CognitoIdentityProviderClient::class)->adminInitiateAuth([
                'UserPoolId' => $pool->id(),
                'ClientId' => $pool->clientId(),
                'AuthFlow' => 'ADMIN_USER_PASSWORD_AUTH',
                'AuthParameters' => ['USERNAME' => $loginEmail, 'PASSWORD' => $password],
            ]);

            return true;
        } catch (CognitoIdentityProviderException) {
            return false;
        }
    }
}
