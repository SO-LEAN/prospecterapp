<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\CountTheSignUpsAwaitingValidation;

use Prospecter\Core\Accounts\Application\Port\ListedSignUpRetriever;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

final readonly class CountTheSignUpsAwaitingValidationHandler implements QueryHandler
{
    public function __construct(private ListedSignUpRetriever $signUps)
    {
    }

    public function __invoke(CountTheSignUpsAwaitingValidation $query, CountTheSignUpsAwaitingValidationOutput $output): void
    {
        $output->present($this->signUps->countWith(SignUpStatus::AwaitingValidation));
    }
}
