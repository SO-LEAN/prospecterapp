<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Application\Account\AccountPage;

interface ListedAccountRetriever
{
    /** The newest first. */
    public function sliceOf(?string $after, int $max): AccountPage;
}
