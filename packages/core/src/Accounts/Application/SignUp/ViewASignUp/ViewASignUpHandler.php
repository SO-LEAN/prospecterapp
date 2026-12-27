<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ViewASignUp;

use Prospecter\Core\Accounts\Application\Port\ListedSignUpRetriever;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

final readonly class ViewASignUpHandler implements QueryHandler
{
    public function __construct(private ListedSignUpRetriever $signUps)
    {
    }

    public function __invoke(ViewASignUp $query, ViewASignUpOutput $output): void
    {
        $output->present($this->signUps->of(new SignUpId($query->id)));
    }
}
