<?php

declare(strict_types=1);

namespace App\SignIn;

use App\Shared\Typed;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;

/**
 * A person's sign-up on Cognito, through the client only the API knows the secret of. The person is a user named by
 * their sign-up's id, whose email the code Cognito sends verifies.
 */
final readonly class SignUps
{
    private const string CONFIRMED = 'CONFIRMED';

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
     * Whether a confirmed user signs in with this email: a member, or a person whose sign-up is confirmed.
     */
    public function isTaken(string $email): bool
    {
        $users = $this->cognito->listUsers(['UserPoolId' => $this->pool->id(), 'Filter' => sprintf('email = "%s"', addcslashes($email, '"\\'))])['Users'] ?? [];

        return array_any(Typed::documents($users), static fn (array $user): bool => self::CONFIRMED === $user['UserStatus']);
    }

    /**
     * What Cognito asks of a client with a secret, for each user it names.
     */
    private function secretHashOf(string $username): string
    {
        return base64_encode(hash_hmac('sha256', $username.$this->pool->signUpClientId(), $this->pool->signUpClientSecret(), true));
    }
}
