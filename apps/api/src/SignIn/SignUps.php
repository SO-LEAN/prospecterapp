<?php

declare(strict_types=1);

namespace App\SignIn;

use App\Shared\Typed;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;

final readonly class SignUps
{
    private const string CONFIRMED = 'CONFIRMED';
    private const string USER_NOT_FOUND = 'UserNotFoundException';
    private const string ALIAS_EXISTS = 'AliasExistsException';

    public function __construct(private CognitoIdentityProviderClient $cognito, private UserPool $pool)
    {
    }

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
     * Cognito checks the code before anything reads who holds the email. The person cannot sign in until their sign-up
     * is validated. MiniStack's pool confirms without verifying the email, and lets two users confirm one email, which
     * Cognito refuses: so the email is marked verified once no other user holds it.
     *
     * @throws CodeRefused         for a wrong or expired code, or a sign-up Cognito does not know
     * @throws EmailTakenMeanwhile when another user confirmed the email first
     */
    public function confirm(string $id, string $code): void
    {
        $email = $this->emailToConfirmOf($id);
        try {
            $this->cognito->confirmSignUp([
                'ClientId' => $this->pool->signUpClientId(),
                'SecretHash' => $this->secretHashOf($id),
                'Username' => $id,
                'ConfirmationCode' => $code,
            ]);
        } catch (CognitoIdentityProviderException $refusal) {
            throw self::ALIAS_EXISTS === $refusal->getAwsErrorCode() ? EmailTakenMeanwhile::by($id) : self::codeRefusal($refusal);
        }
        $this->cognito->adminDisableUser(['UserPoolId' => $this->pool->id(), 'Username' => $id]);
        if ($this->isTaken($email, except: $id)) {
            throw EmailTakenMeanwhile::by($id);
        }
        $this->cognito->adminUpdateUserAttributes(['UserPoolId' => $this->pool->id(), 'Username' => $id, 'UserAttributes' => [['Name' => 'email_verified', 'Value' => 'true']]]);
    }

    public function letSignIn(string $id): void
    {
        $this->cognito->adminEnableUser(['UserPoolId' => $this->pool->id(), 'Username' => $id]);
    }

    public function signUpAgain(string $id, string $email, string $password): void
    {
        $this->cognito->adminDeleteUser(['UserPoolId' => $this->pool->id(), 'Username' => $id]);
        $this->signUp($id, $email, $password);
    }

    public function isTaken(string $email, ?string $except = null): bool
    {
        return array_any($this->confirmedUsersWith($email), static fn (string $username): bool => $except !== $username);
    }

    public function confirmedUserWith(string $email): ?string
    {
        return $this->confirmedUsersWith($email)[0] ?? null;
    }

    /**
     * @return list<string> the names of the confirmed users with this email
     */
    private function confirmedUsersWith(string $email): array
    {
        $users = $this->cognito->listUsers(['UserPoolId' => $this->pool->id(), 'Filter' => sprintf('email = "%s"', addcslashes($email, '"\\'))])['Users'] ?? [];
        $confirmed = array_filter(Typed::documents($users), static fn (array $user): bool => self::CONFIRMED === $user['UserStatus']);

        return Typed::strings(array_column($confirmed, 'Username'));
    }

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
     * @throws CodeRefused for a sign-up Cognito does not know, told as a wrong code
     */
    private function emailToConfirmOf(string $id): string
    {
        return $this->emailOf($id) ?? throw CodeRefused::mismatch();
    }

    private static function codeRefusal(CognitoIdentityProviderException $refusal): \Throwable
    {
        return match ($refusal->getAwsErrorCode()) {
            'CodeMismatchException', self::USER_NOT_FOUND => CodeRefused::mismatch(),
            'ExpiredCodeException' => CodeRefused::expired(),
            default => $refusal,
        };
    }

    private function secretHashOf(string $username): string
    {
        return base64_encode(hash_hmac('sha256', $username.$this->pool->signUpClientId(), $this->pool->signUpClientSecret(), true));
    }
}
