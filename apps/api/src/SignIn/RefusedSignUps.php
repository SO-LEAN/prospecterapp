<?php

declare(strict_types=1);

namespace App\SignIn;

use Prospecter\Core\Accounts\Application\SignUp\ViewMySignUp\KeptSignUp;
use Prospecter\Core\Accounts\Application\SignUp\ViewMySignUp\ViewMySignUp;
use Prospecter\Core\SharedKernel\Application\Exception\ErrorType;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class RefusedSignUps
{
    private const string REFUSED = 'refused';

    public function __construct(
        #[Target]
        private QueryHandler $viewMySignUp,
    ) {
    }

    public function isRefused(string $username): bool
    {
        $kept = new KeptSignUp();

        try {
            $this->viewMySignUp->__invoke(new ViewMySignUp($username), $kept);
        } catch (UseCaseRefused $refusal) {
            return ErrorType::NotFound === $refusal->type ? false : throw $refusal;
        }

        return self::REFUSED === $kept->signUp->status;
    }
}
