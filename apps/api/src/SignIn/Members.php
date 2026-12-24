<?php

declare(strict_types=1);

namespace App\SignIn;

use App\Security\AccessRemoved;
use Prospecter\Core\Accounts\Application\Account\ViewMyAccount\KeptAccount;
use Prospecter\Core\Accounts\Application\Account\ViewMyAccount\ViewMyAccount;
use Prospecter\Core\SharedKernel\Application\Exception\ErrorType;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Neither a sign-up's user nor a removed member's user is a member.
 */
final readonly class Members
{
    public function __construct(
        private Credentials $credentials,
        #[Target]
        private QueryHandler $viewMyAccount,
    ) {
    }

    public function signingInWith(string $loginEmail): ?string
    {
        $user = $this->credentials->memberSigningInWith($loginEmail);

        return null !== $user && $this->isAMember($user) ? $user : null;
    }

    private function isAMember(string $user): bool
    {
        try {
            $this->viewMyAccount->__invoke(new ViewMyAccount($user), new KeptAccount());
        } catch (UseCaseRefused $refusal) {
            return ErrorType::NotFound === $refusal->type || AccessRemoved::REFUSED_AS === $refusal->reason ? false : throw $refusal;
        }

        return true;
    }
}
