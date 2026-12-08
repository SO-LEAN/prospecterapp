<?php

declare(strict_types=1);

namespace App\SignIn;

use App\Shared\Typed;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;

/**
 * A person's sign-up on Cognito, through the client only the API knows the secret of. The person is a user named by
 * their sign-up's id, whose email the code Cognito sends verifies (ADR 0262).
 */
final readonly class SignUps
{
    private const string CONFIRMED = 'CONFIRMED';
    private const string USER_NOT_FOUND = 'UserNotFoundException';
    private const string ALIAS_EXISTS = 'AliasExistsException';

    public function __construct(private CognitoIdentityProviderClient $cognito, private UserPool $pool)
    {
    }

    /**
     * Cognito keeps the person unconfirmed, and emails them a code.
     */
    public function signUp(string $id, string $email, string $password): void
    {
        $this->cognito->signUp([
            'ClientId' => $this->pool->signUpClientId(),
            'SecretHash' => $this->secretHashOf($id),
            'Username' => $id,
            'Password' => $password,
            'UserAttributes' => [['Name' => 'email', 'Value' => $email]],
        ]);
    }

    /**
     * Cognito checks the code it emailed, which verifies the email. The person then signs in with it, once their user is
     * enabled. MiniStack's pool confirms without verifying, so the API says the email is verified too. An email that
     * another user confirmed meanwhile leaves this one unconfirmed.
     *
     * @return bool whether Cognito confirmed the sign-up
     *
     * @throws SignUpCodeRefused
     */
    public function confirm(string $id, string $code): bool
    {
        try {
            $this->cognito->confirmSignUp([
                'ClientId' => $this->pool->signUpClientId(),
                'SecretHash' => $this->secretHashOf($id),
                'Username' => $id,
                'ConfirmationCode' => $code,
            ]);
        } catch (CognitoIdentityProviderException $refusal) {
            return self::ALIAS_EXISTS === $refusal->getAwsErrorCode() ? false : throw self::codeRefusal($refusal);
        }
        $this->cognito->adminUpdateUserAttributes(['UserPoolId' => $this->pool->id(), 'Username' => $id, 'UserAttributes' => [['Name' => 'email_verified', 'Value' => 'true']]]);

        return true;
    }

    /**
     * The email the person signed up with, or none for a sign-up Cognito does not know.
     */
    public function emailOf(string $id): ?string
    {
        try {
            $attributes = $this->cognito->adminGetUser(['UserPoolId' => $this->pool->id(), 'Username' => $id])['UserAttributes'] ?? [];
        } catch (CognitoIdentityProviderException $failure) {
            return self::USER_NOT_FOUND === $failure->getAwsErrorCode() ? null : throw $failure;
        }

        return Typed::string(array_column(Typed::documents($attributes), 'Value', 'Name')['email']);
    }

    /**
     * Keeps the person from signing in while their sign-up awaits its validation.
     */
    public function disable(string $id): void
    {
        $this->cognito->adminDisableUser(['UserPoolId' => $this->pool->id(), 'Username' => $id]);
    }

    /**
     * Whether a confirmed user signs in with this email: a member, or a person whose sign-up is confirmed.
     */
    public function isTaken(string $email): bool
    {
        $users = $this->cognito->listUsers(['UserPoolId' => $this->pool->id(), 'Filter' => sprintf('email = "%s"', addcslashes($email, '"\\'))])['Users'] ?? [];

        return array_any(Typed::documents($users), static fn (array $user): bool => self::CONFIRMED === $user['UserStatus']);
    }

    private static function codeRefusal(CognitoIdentityProviderException $refusal): \Throwable
    {
        return match ($refusal->getAwsErrorCode()) {
            'CodeMismatchException', self::USER_NOT_FOUND => SignUpCodeRefused::mismatch(),
            'ExpiredCodeException' => SignUpCodeRefused::expired(),
            default => $refusal,
        };
    }

    /**
     * What Cognito asks of a client with a secret, for each user it names.
     */
    private function secretHashOf(string $username): string
    {
        return base64_encode(hash_hmac('sha256', $username.$this->pool->signUpClientId(), $this->pool->signUpClientSecret(), true));
    }
}
