<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging;

use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Repository\ProspectingStatusRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class ProspectingStatusRecorder
{
    public function __construct(private ProspectingStatusRepository $statuses)
    {
    }

    public function record(AccountId $accountId, Holder $holder, ProspectingStatus $status): void
    {
        if (ProspectingStatus::NeverContacted === $status) {
            $this->statuses->forget($accountId, $holder);
        } else {
            $this->statuses->keep($accountId, $holder, $status);
        }
    }
}
