<?php

declare(strict_types=1);

namespace App\Security;

use App\Shared\Typed;
use App\SignIn\UserPool;
use Prospecter\Core\Accounts\Application\Account\ConsultMyAccount\ConsultMyAccount;
use Prospecter\Core\Accounts\Application\Account\ConsultMyAccount\KeptAccount;
use Prospecter\Core\Accounts\Application\SignUp\ConsultMySignUp\ConsultMySignUp;
use Prospecter\Core\Accounts\Application\SignUp\ConsultMySignUp\KeptSignUp;
use Prospecter\Core\SharedKernel\Application\Exception\ErrorType;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\AttributesBasedUserProviderInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Loads the member that an access token names (its subject is the member id), as Symfony security sees them. A member
 * of the user pool's group `super_administrators` also holds the super administrator's role. A token that names a
 * refused sign-up instead of a member is told so (ADR 0262).
 *
 * @implements AttributesBasedUserProviderInterface<User>
 */
final readonly class MemberProvider implements AttributesBasedUserProviderInterface
{
    /** The attribute of the token that lists its user's groups in the user pool. */
    public const string GROUPS = 'groups';

    /** The status of a refused sign-up, as the core answers it. */
    private const string REFUSED = 'refused';

    public function __construct(
        #[Target]
        private QueryHandler $consultMyAccount,
        #[Target]
        private QueryHandler $consultMySignUp,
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
            throw ErrorType::NotFound === $refusal->type ? $this->noMember($identifier, $refusal) : $refusal;
        }

        return User::from($kept->account, superAdministrator: in_array(UserPool::SUPER_ADMINISTRATORS, Typed::strings($attributes[self::GROUPS] ?? []), true));
    }

    /**
     * Why nobody signs in under this id: their sign-up is refused, or nobody is a member under it.
     */
    private function noMember(string $identifier, UseCaseRefused $unknownMember): AuthenticationException
    {
        return $this->isARefusedSignUp($identifier) ? new SignUpRefused() : new UserNotFoundException('Unknown member', previous: $unknownMember);
    }

    private function isARefusedSignUp(string $identifier): bool
    {
        $kept = new KeptSignUp();

        try {
            $this->consultMySignUp->__invoke(new ConsultMySignUp($identifier), $kept);
        } catch (UseCaseRefused $refusal) {
            return ErrorType::NotFound === $refusal->type ? false : throw $refusal;
        }

        return self::REFUSED === $kept->signUp->status;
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
