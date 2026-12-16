<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Application\Account\AccountPage;

/**
 * Reads the accounts as a super administrator sees them, without restoring them (ADR 0088).
 */
interface ListedAccountRetriever
{
    /**
     * The accounts, the newest first, after the given cursor.
     */
    public function sliceOf(?string $after, int $max): AccountPage;
}
