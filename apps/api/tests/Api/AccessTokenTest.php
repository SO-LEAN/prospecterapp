<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Demo\DemoData;
use App\Security\User;
use App\Shared\Typed;
use App\SignIn\Credentials;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Clock\MockClock;
use Tests\App\Base\ApiTestCase;

/**
 * The API trusts an access token of the user pool only (ADR 0052): signed with one of its keys, issued for the
 * SPA, an access token and not an id token, not expired, naming a member.
 */
#[Group('api')]
class AccessTokenTest extends ApiTestCase
{
    public function testTheApiRequiresAnAccessToken(): void
    {
        $problem = $this->requestJson('GET', '/api/me');

        $this->assertResponseStatusCodeSame(401);
        $this->assertResponseHeaderSame('WWW-Authenticate', 'Bearer');
        $this->assertSame('Unauthorized', $problem['title']);
    }

    public function testATokenNamingAMemberOpensTheApi(): void
    {
        $this->login();

        $this->requestJson('GET', '/api/me');

        $this->assertResponseIsSuccessful();
    }

    public function testAnExpiredTokenIsRefused(): void
    {
        $token = $this->tokensOf(DemoData::PROSPECTOR)['AccessToken'];
        self::service(MockClock::class, 'app.token_clock')->modify('+2 hours');

        $this->withToken($token);

        $this->assertResponseStatusCodeSame(401);
    }

    public function testATokenForAnotherClientIsRefused(): void
    {
        $this->withToken($this->tokensOf(DemoData::PROSPECTOR, $this->anotherClient())['AccessToken']);

        $this->assertResponseStatusCodeSame(401);
    }

    public function testAnIdTokenIsNotAnAccessToken(): void
    {
        $this->withToken($this->tokensOf(DemoData::PROSPECTOR)['IdToken']);

        $this->assertResponseStatusCodeSame(401);
    }

    public function testATokenNotSignedByTheUserPoolIsRefused(): void
    {
        [$header, $payload] = explode('.', $this->tokensOf(DemoData::PROSPECTOR)['AccessToken']);

        $this->withToken($header.'.'.$payload.'.forged-signature');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testATokenNamingNoMemberIsRefused(): void
    {
        $stranger = '01900000-0000-7000-8000-0000000000ff';
        self::service(Credentials::class)->register($stranger, 'stranger@competitor.io', 'password');

        $this->withToken($this->tokensOf($stranger)['AccessToken']);

        $this->assertResponseStatusCodeSame(401);
    }

    public function testAMemberOfTheSuperAdministratorsGroupHoldsTheSuperAdministratorSRole(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $this->assertContains(User::SUPER_ADMIN, $this->rolesHeld());
    }

    public function testAnOrdinaryMemberDoesNotHoldTheSuperAdministratorSRole(): void
    {
        $this->login();

        $this->assertNotContains(User::SUPER_ADMIN, $this->rolesHeld());
    }

    public function testARefusedTokenGetsAProblemTellingTheTokenIsInvalid(): void
    {
        $problem = $this->withToken('not-a-token');

        $this->assertResponseStatusCodeSame(401);
        $this->assertResponseHeaderSame('Content-Type', 'application/problem+json');
        $this->assertResponseHeaderSame('WWW-Authenticate', 'Bearer error="invalid_token"');
        $this->assertSame('Unauthorized', $problem['title']);
        $this->assertSame(401, $problem['status']);
        $this->assertSame('A valid access token of the user pool is required.', $problem['detail']);
    }

    /**
     * @return array<string> the roles of the member that the access token names, as the firewall signed them in
     */
    private function rolesHeld(): array
    {
        $this->keepTheKernel();
        $this->requestJson('GET', '/api/me');
        $this->assertResponseIsSuccessful();

        return Typed::object(self::service(Security::class, 'security.helper')->getUser(), User::class)->getRoles();
    }

    /**
     * @return array<string, mixed>
     */
    private function withToken(string $token): array
    {
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.$token);

        return $this->requestJson('GET', '/api/me');
    }

    private function anotherClient(): string
    {
        $created = self::service(CognitoIdentityProviderClient::class)->createUserPoolClient([
            'UserPoolId' => self::service(UserPool::class)->id(),
            'ClientName' => 'another-client',
            'ExplicitAuthFlows' => ['ALLOW_ADMIN_USER_PASSWORD_AUTH'],
        ]);

        return Typed::string(Typed::document($created['UserPoolClient'])['ClientId']);
    }
}
