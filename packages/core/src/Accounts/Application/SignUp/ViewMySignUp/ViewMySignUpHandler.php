<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ViewMySignUp;

use Prospecter\Core\Accounts\Application\Port\MySignUpRetriever;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

final readonly class ViewMySignUpHandler implements QueryHandler
{
    public function __construct(private MySignUpRetriever $mySignUpRetriever)
    {
    }

    public function __invoke(ViewMySignUp $query, ViewMySignUpOutput $output): void
    {
        $output->present($this->mySignUpRetriever->of(new SignUpId($query->signUpId)));
    }
}
