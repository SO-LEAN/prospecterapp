<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ConsultMySignUp;

use Prospecter\Core\Accounts\Application\Port\MySignUpRetriever;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

final readonly class ConsultMySignUpHandler implements QueryHandler
{
    public function __construct(private MySignUpRetriever $mySignUpRetriever)
    {
    }

    public function __invoke(ConsultMySignUp $query, ConsultMySignUpOutput $output): void
    {
        $output->present($this->mySignUpRetriever->of(new SignUpId($query->signUpId)));
    }
}
