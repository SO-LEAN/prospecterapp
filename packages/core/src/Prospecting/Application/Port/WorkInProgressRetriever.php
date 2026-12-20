<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\WorkInProgress;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads what a member still has in progress without restoring their exchanges and to-dos (ADR 0088).
 */
interface WorkInProgressRetriever
{
    /**
     * Counts the account's exchanges the member still has planned at `at` or later, and the account's to-dos they
     * have not done yet. Each list is counted whole (ADR 0075).
     */
    public function of(AccountId $accountId, MemberId $member, \DateTimeImmutable $at): WorkInProgress;
}
