<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface SalesAccounts
{
    /**
     * @return iterable<AccountId>
     */
    public function all(): iterable;
}
