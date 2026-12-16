<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\ListTheAccounts;

use Prospecter\Core\Accounts\Application\Port\ListedAccountRetriever;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

final readonly class ListTheAccountsHandler implements QueryHandler
{
    public function __construct(private ListedAccountRetriever $accounts)
    {
    }

    public function __invoke(ListTheAccounts $query, ListTheAccountsOutput $output): void
    {
        $output->present($this->accounts->sliceOf($query->after, $query->max));
    }
}
