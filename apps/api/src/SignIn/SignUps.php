<?php

declare(strict_types=1);

namespace App\SignIn;

use App\Shared\Typed;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;

/**
 * A person's sign-up on Cognito, through the client whose secret only the API knows. The person is a user named by
 * their sign-up's id. The code that Cognito emails verifies their email (ADR 0262).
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
     * Cognito checks the code it emailed, which verifies the email, before anything reads who holds that email. The
     * person cannot sign in until their sign-up is validated. MiniStack's pool confirms without verifying, so the API
     * says the email is verified too, once no other user holds it: its pool lets two users confirm one email, which
     * Cognito refuses.
     *
     * @throws SignUpCodeRefused   for a wrong or expired code, or a sign-up Cognito does not know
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

    /**
     * The person signs in from now on, their member id being their sign-up's id: as the founder of the account that
     * their accepted sign-up opens, as a member of the account that their sign-up is attached to, or to read their
     * sign-up's refusal.
     */
    public function letSignIn(string $id): void
    {
        $this->cognito->adminEnableUser(['UserPoolId' => $this->pool->id(), 'Username' => $id]);
    }

    /**
     * The person signs up again under their sign-up's id (ADR 0262). Cognito forgets their former user, and emails them
     * a new code, as for a first sign-up.
     */
    public function signUpAgain(string $id, string $email, string $password): void
    {
        $this->cognito->adminDeleteUser(['UserPoolId' => $this->pool->id(), 'Username' => $id]);
        $this->signUp($id, $email, $password);
    }

    /**
     * Whether a confirmed user, other than the one given, signs in with this email: a member, or a person whose sign-up
     * is confirmed.
     */
    public function isTaken(string $email, ?string $except = null): bool
    {
        return array_any($this->confirmedUsersWith($email), static fn (string $username): bool => $except !== $username);
    }

    /**
     * The confirmed user who signs in with this email, if any: a member, or a person whose sign-up is confirmed.
     */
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

    /**
     * The email the person signed up with, or null when Cognito no longer knows them.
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
     * @throws SignUpCodeRefused for a sign-up Cognito does not know, told as a wrong code
     */
    private function emailToConfirmOf(string $id): string
    {
        return $this->emailOf($id) ?? throw SignUpCodeRefused::mismatch();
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
