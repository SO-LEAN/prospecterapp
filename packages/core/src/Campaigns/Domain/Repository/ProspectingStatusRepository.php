<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Repository;

use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/** A holder without a kept status was never contacted (ADR 0138). */
interface ProspectingStatusRepository
{
    public function keep(AccountId $accountId, Holder $holder, ProspectingStatus $status): void;

    public function forget(AccountId $accountId, Holder $holder): void;
}
