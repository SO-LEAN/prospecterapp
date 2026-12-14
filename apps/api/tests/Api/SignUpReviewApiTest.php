<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Shared\Typed;
use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * The super administrator reviews the sign-ups whose email is confirmed (ADR 0262). The email shown is the one
 * Cognito keeps.
 */
#[Group('api')]
class SignUpReviewApiTest extends ApiTestCase
{
    use ReadsResources;

    /** MiniStack's user pool checks no code */
    private const string THE_CODE_EMAILED = '123456';

    public function testTheSuperAdministratorListsTheSignUpsToValidateTheOldestFirst(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->signUp('paul@exemple.fr', 'Garage Dupont');
        $durand = $this->aConfirmedSignUp('marc@exemple.fr', 'Boulangerie Durand');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $list = $this->requestJson('GET', '/api/sign-ups');

        $this->assertResponseIsSuccessful();
        $this->assertSame([
            [$martin, 'Atelier Martin', 'SARL', 'julie@exemple.fr', 'awaitingValidation', 1, '/api/sign-ups/'.$martin],
            [$durand, 'Boulangerie Durand', 'SARL', 'marc@exemple.fr', 'awaitingValidation', 1, '/api/sign-ups/'.$durand],
        ], array_map(self::summaryOf(...), self::recordsAt($list, 'items')));
        $this->assertSame(['self' => ['href' => '/api/sign-ups?list=toValidate', 'method' => 'GET']], $list['_links']);
    }

    public function testTheSuperAdministratorViewsASignUp(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $signUp = $this->requestJson('GET', '/api/sign-ups/'.$martin);

        $this->assertResponseIsSuccessful();
        $this->assertSame([$martin, 'Atelier Martin', 'SARL', 'julie@exemple.fr', 'awaitingValidation', 1, '/api/sign-ups/'.$martin], self::summaryOf($signUp));
        $this->assertSame(['2026-10-15T09:00:00+00:00', '2026-10-15T09:00:00+00:00'], [$signUp['signedUpAt'], $signUp['modifiedAt']]);
    }

    public function testAnUnknownSignUpIsNotFound(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $problem = $this->requestJson('GET', '/api/sign-ups/'.self::newIdentity());

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('unknownSignUp', $problem['reason']);
    }

    public function testAnUnknownListIsRefused(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $this->requestJson('GET', '/api/sign-ups?list=accepted');

        $this->assertResponseStatusCodeSame(422);
    }

    /**
     * @param array<string, mixed> $signUp
     *
     * @return list<mixed>
     */
    private static function summaryOf(array $signUp): array
    {
        return [
            $signUp['id'],
            self::valueAt($signUp, 'organization', 'corporateName'),
            self::valueAt($signUp, 'organization', 'form'),
            $signUp['email'],
            $signUp['status'],
            $signUp['attempts'],
            self::valueAt($signUp, '_links', 'self', 'href'),
        ];
    }

    private function aConfirmedSignUp(string $email, string $corporateName): string
    {
        $id = $this->signUp($email, $corporateName);
        $this->requestJson('POST', sprintf('/api/sign-ups/%s/confirmation', $id), ['code' => self::THE_CODE_EMAILED]);

        return $id;
    }

    private function signUp(string $email, string $corporateName): string
    {
        return Typed::string($this->requestJson('POST', '/api/sign-ups', ['corporateName' => $corporateName, 'form' => 'SARL', 'email' => $email, 'password' => 'a long password'])['id'] ?? null);
    }
}
