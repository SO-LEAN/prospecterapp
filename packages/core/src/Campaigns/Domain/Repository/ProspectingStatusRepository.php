<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Repository;

use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The prospecting status of each account's organizations and contacts, as Prospecting last reported it. It sets the tag
 * of their status (ADR 0138). A holder without one was never contacted.
 */
interface ProspectingStatusRepository
{
    public function keep(AccountId $accountId, Holder $holder, ProspectingStatus $status): void;

    public function forget(AccountId $accountId, Holder $holder): void;
}
