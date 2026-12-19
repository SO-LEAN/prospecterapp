<?php

declare(strict_types=1);

namespace App\SignIn;

use Prospecter\Core\Accounts\Application\Account\ConsultMyAccount\ConsultMyAccount;
use Prospecter\Core\Accounts\Application\Account\ConsultMyAccount\KeptAccount;
use Prospecter\Core\SharedKernel\Application\Exception\ErrorType;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Finds the member who signs in with a login email. The user pool knows who signs in with it, and Accounts whether
 * that user is a member: a sign-up's user is none.
 */
final readonly class Members
{
    public function __construct(
        private Credentials $credentials,
        #[Target]
        private QueryHandler $consultMyAccount,
    ) {
    }

    /**
     * @return string|null the member's id, or null when no member signs in with this email
     */
    public function signingInWith(string $loginEmail): ?string
    {
        $user = $this->credentials->memberSigningInWith($loginEmail);

        return null !== $user && $this->isAMember($user) ? $user : null;
    }

    private function isAMember(string $user): bool
    {
        try {
            $this->consultMyAccount->__invoke(new ConsultMyAccount($user), new KeptAccount());
        } catch (UseCaseRefused $refusal) {
            return ErrorType::NotFound === $refusal->type ? false : throw $refusal;
        }

        return true;
    }
}
