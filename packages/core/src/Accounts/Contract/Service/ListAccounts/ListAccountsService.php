<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ListAccounts;

/** It refuses nothing (ADR 0045, 0089). */
interface ListAccountsService
{
    public function __invoke(ListAccounts $query, ListAccountsOutput $output): void;
}
