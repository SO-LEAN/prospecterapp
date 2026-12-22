<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface TaggedAccounts
{
    /**
     * @return iterable<AccountId>
     */
    public function all(): iterable;
}
