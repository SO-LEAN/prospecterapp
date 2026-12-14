<?php

declare(strict_types=1);

namespace App\Security;

use App\Shared\Typed;
use App\SignIn\UserPool;
use Prospecter\Core\Accounts\Application\Account\ConsultMyAccount\ConsultMyAccount;
use Prospecter\Core\Accounts\Application\Account\ConsultMyAccount\KeptAccount;
use Prospecter\Core\SharedKernel\Application\Exception\ErrorType;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\AttributesBasedUserProviderInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Loads the member that an access token names (its subject is the member id), as Symfony security sees them. A member
 * of the user pool's group `super_administrators` also holds the super administrator's role (ADR 0262).
 *
 * @implements AttributesBasedUserProviderInterface<User>
 */
final readonly class MemberProvider implements AttributesBasedUserProviderInterface
{
    /** The attribute of the token that lists its user's groups in the user pool. */
    public const string GROUPS = 'groups';

    public function __construct(
        #[Target]
        private QueryHandler $consultMyAccount,
    ) {
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function loadUserByIdentifier(string $identifier, array $attributes = []): User
    {
        if (!Uuid::isValid($identifier)) {
            throw new UserNotFoundException('Unknown member');
        }

        $kept = new KeptAccount();

        try {
            $this->consultMyAccount->__invoke(new ConsultMyAccount($identifier), $kept);
        } catch (UseCaseRefused $refusal) {
            throw ErrorType::NotFound === $refusal->type ? new UserNotFoundException('Unknown member', previous: $refusal) : $refusal;
        }

        return User::from($kept->account, superAdministrator: in_array(UserPool::SUPER_ADMINISTRATORS, Typed::strings($attributes[self::GROUPS] ?? []), true));
    }

    public function refreshUser(UserInterface $user): User
    {
        throw new UnsupportedUserException('The API is stateless');
    }

    public function supportsClass(string $class): bool
    {
        return User::class === $class;
    }
}
