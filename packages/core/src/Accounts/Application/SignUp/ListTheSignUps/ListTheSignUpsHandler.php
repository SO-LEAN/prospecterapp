<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ListTheSignUps;

use Prospecter\Core\Accounts\Application\Port\ListedSignUpRetriever;
use Prospecter\Core\Accounts\Domain\Model\SignUpList;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

final readonly class ListTheSignUpsHandler implements QueryHandler
{
    public function __construct(private ListedSignUpRetriever $signUps)
    {
    }

    public function __invoke(ListTheSignUps $query, ListTheSignUpsOutput $output): void
    {
        $output->present($this->signUps->sliceIn(SignUpList::from($query->list), $query->after, $query->max));
    }
}
