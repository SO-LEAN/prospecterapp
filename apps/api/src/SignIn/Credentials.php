<?php

declare(strict_types=1);

namespace App\SignIn;

use App\Shared\Typed;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;

/**
 * What a member signs in with, which Cognito keeps (ADR 0032, 0052): a login email and a password. The login email is
 * unique on the platform, and distinct from the contact email in the member's profile. The Cognito user's name is the
 * member id.
 */
final readonly class Credentials
{
    private const string USER_NOT_FOUND = 'UserNotFoundException';

    /** The factor an authenticator app gives, as the user pool names it. */
    private const string AUTHENTICATOR_APP = 'SOFTWARE_TOKEN_MFA';

    public function __construct(private CognitoIdentityProviderClient $cognito, private UserPool $pool)
    {
    }

    public function register(string $memberId, string $loginEmail, string $password): void
    {
        $this->ensureFree($loginEmail, $memberId);
        $this->cognito->adminCreateUser([
            'UserPoolId' => $this->pool->id(),
            'Username' => $memberId,
            'UserAttributes' => self::verified($loginEmail),
            'MessageAction' => 'SUPPRESS',
        ]);
        $this->changePassword($memberId, $password);
    }

    /**
     * The invited member will sign in with this email. Cognito resets only a confirmed user's password, so the user
     * gets a password that nobody knows until `sendTheInvitation()`. Nothing is emailed yet.
     *
     * @throws LoginEmailTaken
     */
    public function prepareTheInvitation(string $memberId, string $loginEmail): void
    {
        $this->register($memberId, $loginEmail, self::passwordNobodyKnows());
    }

    /**
     * Cognito emails the invited member a code to choose their password, as for a forgotten one.
     */
    public function sendTheInvitation(string $memberId): void
    {
        $this->cognito->adminResetUserPassword(['UserPoolId' => $this->pool->id(), 'Username' => $memberId]);
    }

    /**
     * Withdraws the credentials of a member whom the core refused to register: nobody signs in as that member.
     */
    public function withdraw(string $memberId): void
    {
        $this->cognito->adminDeleteUser(['UserPoolId' => $this->pool->id(), 'Username' => $memberId]);
    }

    /**
     * A removed member is signed out everywhere, so that they get no new token. Their user stays enabled: once they
     * sign in with their password, the API tells them their access was removed. The user keeps their email, so that the
     * member can be invited back with it (ADR 0075).
     */
    public function revoke(string $memberId): void
    {
        $this->signOutEverywhere($memberId);
    }

    /**
     * The member signs in again, once invited back: a no-op for a newcomer, and for a member removed since their user
     * stays enabled. A member removed before that change still has a disabled user (ADR 0075).
     */
    public function letSignInAgain(string $memberId): void
    {
        $this->cognito->adminEnableUser(['UserPoolId' => $this->pool->id(), 'Username' => $memberId]);
    }

    public function loginEmailOf(string $memberId): string
    {
        $attributes = $this->cognito->adminGetUser(['UserPoolId' => $this->pool->id(), 'Username' => $memberId])['UserAttributes'] ?? [];

        return Typed::string(array_column(Typed::array($attributes), 'Value', 'Name')['email']);
    }

    /**
     * The app is off while the member has no credentials yet.
     */
    public function authenticatorAppIsOn(string $memberId): bool
    {
        try {
            $factors = $this->cognito->adminGetUser(['UserPoolId' => $this->pool->id(), 'Username' => $memberId])['UserMFASettingList'] ?? [];
        } catch (CognitoIdentityProviderException $failure) {
            return self::USER_NOT_FOUND === $failure->getAwsErrorCode() ? false : throw $failure;
        }

        return in_array(self::AUTHENTICATOR_APP, Typed::strings($factors), true);
    }

    /**
     * None while the member has no credentials yet.
     */
    public function loginEmailIfAnyOf(string $memberId): ?string
    {
        try {
            return $this->loginEmailOf($memberId);
        } catch (CognitoIdentityProviderException $failure) {
            return self::USER_NOT_FOUND === $failure->getAwsErrorCode() ? null : throw $failure;
        }
    }

    /**
     * @throws LoginEmailTaken
     */
    public function changeLoginEmail(string $memberId, string $loginEmail): void
    {
        $this->ensureFree($loginEmail, $memberId);

        try {
            $this->cognito->adminUpdateUserAttributes(['UserPoolId' => $this->pool->id(), 'Username' => $memberId, 'UserAttributes' => self::verified($loginEmail)]);
        } catch (CognitoIdentityProviderException $failure) {
            throw 'AliasExistsException' === $failure->getAwsErrorCode() ? new LoginEmailTaken() : $failure;
        }
    }

    /**
     * Cognito keeps the new email pending and emails it a code. The member signs in with their current email until they
     * verify the new one.
     */
    public function requestEmailChange(string $memberId, string $newEmail): void
    {
        $this->cognito->adminUpdateUserAttributes(['UserPoolId' => $this->pool->id(), 'Username' => $memberId, 'UserAttributes' => [['Name' => 'email', 'Value' => $newEmail]]]);
    }

    /**
     * Cognito checks the code it emailed to the new email, with the member's own access token, then the member signs in
     * with the new email.
     *
     * @throws CodeRefused for a wrong code, or one that expired or that nobody asked for
     */
    public function confirmEmailChange(string $accessToken, string $code): void
    {
        try {
            $this->cognito->verifyUserAttribute(['AccessToken' => $accessToken, 'AttributeName' => 'email', 'Code' => $code]);
        } catch (CognitoIdentityProviderException $refusal) {
            throw match ($refusal->getAwsErrorCode()) {
                'CodeMismatchException' => CodeRefused::mismatch(),
                'ExpiredCodeException' => CodeRefused::expiredEmailCode(),
                default => $refusal,
            };
        }
    }

    public function changePassword(string $memberId, string $password): void
    {
        $this->cognito->adminSetUserPassword(['UserPoolId' => $this->pool->id(), 'Username' => $memberId, 'Password' => $password, 'Permanent' => true]);
    }

    public function turnAuthenticatorAppOff(string $memberId): void
    {
        $this->cognito->adminSetUserMFAPreference(['UserPoolId' => $this->pool->id(), 'Username' => $memberId, 'SoftwareTokenMfaSettings' => ['Enabled' => false, 'PreferredMfa' => false]]);
    }

    /**
     * Revokes every refresh token of the member, their AIs' included. Their access tokens stay valid until they expire.
     */
    public function signOutEverywhere(string $memberId): void
    {
        $this->cognito->adminUserGlobalSignOut(['UserPoolId' => $this->pool->id(), 'Username' => $memberId]);
    }

    public function memberSigningInWith(string $loginEmail): ?string
    {
        return $this->usersSigningInWith($loginEmail)[0] ?? null;
    }

    /**
     * Checks the email before writing. As a safety net, Cognito also refuses a second holder of a verified alias.
     *
     * @throws LoginEmailTaken
     */
    public function ensureFree(string $loginEmail, string $memberId): void
    {
        if ([] !== array_diff($this->usersSigningInWith($loginEmail), [$memberId])) {
            throw new LoginEmailTaken();
        }
    }

    /**
     * @return list<string> the member ids
     */
    private function usersSigningInWith(string $loginEmail): array
    {
        $users = $this->cognito->listUsers(['UserPoolId' => $this->pool->id(), 'Filter' => sprintf('email = "%s"', addcslashes($loginEmail, '"\\'))])['Users'] ?? [];

        return Typed::strings(array_column(Typed::array($users), 'Username'));
    }

    private static function passwordNobodyKnows(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * @return list<array{Name: string, Value: string}>
     */
    private static function verified(string $loginEmail): array
    {
        return [['Name' => 'email', 'Value' => $loginEmail], ['Name' => 'email_verified', 'Value' => 'true']];
    }
}
