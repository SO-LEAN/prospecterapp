<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Repository\ProspectingStatusRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The statuses that Campaigns keeps in the InMemoryDatabase, by account then by holder, as its table keeps them.
 */
final readonly class InMemoryProspectingStatusRepository implements ProspectingStatusRepository
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function keep(AccountId $accountId, Holder $holder, ProspectingStatus $status): void
    {
        $this->database->storeCampaignsStatus($accountId->value, $holder, $status);
    }

    public function forget(AccountId $accountId, Holder $holder): void
    {
        $this->database->forgetCampaignsStatus($accountId->value, $holder);
    }
}
