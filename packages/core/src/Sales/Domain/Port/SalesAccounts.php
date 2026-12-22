<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Prospecter's accounts, as Accounts lists them through its published service `ListAccountsService` (ADR 0045, 0089).
 */
interface SalesAccounts
{
    /**
     * @return iterable<AccountId>
     */
    public function all(): iterable;
}
