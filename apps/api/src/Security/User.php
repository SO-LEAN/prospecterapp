<?php

declare(strict_types=1);

namespace App\Security;

use App\Shared\Typed;
use Prospecter\Core\Accounts\Application\Account\MyAccount;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The member that an access token names, as Symfony security sees them: their roles, their ids for the commands and
 * queries, and whether their account requires them to sign in with a second factor.
 */
final readonly class User implements UserInterface
{
    /**
     * The role of a member who may manage personal data (ADR 0031).
     */
    public const string PERSONAL_DATA = 'ROLE_PERSONAL_DATA';

    /**
     * The role of a member of the user pool's group `super_administrators`, who validates the sign-ups (ADR 0262).
     */
    public const string SUPER_ADMIN = 'ROLE_SUPER_ADMIN';

    /**
     * @param list<string> $roles
     */
    public function __construct(
        private string $id,
        private string $accountId,
        private string $personId,
        private array $roles,
        private bool $secondFactorRequired = false,
    ) {
    }

    public static function from(MyAccount $myAccount, bool $superAdministrator = false): self
    {
        return new self($myAccount->memberId, $myAccount->accountId, $myAccount->personId, [...$myAccount->roles, ...($superAdministrator ? [self::SUPER_ADMIN] : [])], $myAccount->twoFactorRequired);
    }

    public function getRoles(): array
    {
        return $this->roles;
    }

    public function getUserIdentifier(): string
    {
        return Typed::filledString($this->id);
    }

    public function memberId(): string
    {
        return $this->id;
    }

    public function accountId(): string
    {
        return $this->accountId;
    }

    public function personId(): string
    {
        return $this->personId;
    }

    public function isRequiredASecondFactor(): bool
    {
        return $this->secondFactorRequired;
    }
}
