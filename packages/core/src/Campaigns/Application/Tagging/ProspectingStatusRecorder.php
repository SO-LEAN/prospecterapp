<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging;

use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Repository\ProspectingStatusRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Keeps the status that Prospecting gives a holder now (ADR 0138). The worker or a rebuild receives it. A holder never
 * contacted needs none kept, so its status is forgotten: an organization or a contact whose exchanges went with it
 * then leaves nothing behind.
 */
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
