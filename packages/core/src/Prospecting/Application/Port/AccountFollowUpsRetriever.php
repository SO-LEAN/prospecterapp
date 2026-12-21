<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Organization\AccountFollowUps;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads an account's follow-ups and the names of the organizations it prospects, without restoring them (ADR 0088).
 */
interface AccountFollowUpsRetriever
{
    public function of(AccountId $accountId): AccountFollowUps;
}
