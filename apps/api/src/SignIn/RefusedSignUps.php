<?php

declare(strict_types=1);

namespace App\SignIn;

use Prospecter\Core\Accounts\Application\SignUp\ConsultMySignUp\ConsultMySignUp;
use Prospecter\Core\Accounts\Application\SignUp\ConsultMySignUp\KeptSignUp;
use Prospecter\Core\SharedKernel\Application\Exception\ErrorType;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Whether a user of the pool is a person whose sign-up the super administrator refused (ADR 0262). They sign in to read
 * the refusal, and sign up again with the same email.
 */
final readonly class RefusedSignUps
{
    /** The status of a refused sign-up, as the core answers it. */
    private const string REFUSED = 'refused';

    public function __construct(
        #[Target]
        private QueryHandler $consultMySignUp,
    ) {
    }

    public function isRefused(string $username): bool
    {
        $kept = new KeptSignUp();

        try {
            $this->consultMySignUp->__invoke(new ConsultMySignUp($username), $kept);
        } catch (UseCaseRefused $refusal) {
            return ErrorType::NotFound === $refusal->type ? false : throw $refusal;
        }

        return self::REFUSED === $kept->signUp->status;
    }
}
