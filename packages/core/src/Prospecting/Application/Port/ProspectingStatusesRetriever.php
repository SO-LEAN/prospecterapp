<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Facts\ProspectingStatuses;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ProspectingStatusesRetriever
{
    /**
     * @param list<OrganizationId> $organizations
     * @param list<ContactId>      $contacts
     */
    public function of(AccountId $accountId, array $organizations, array $contacts): ProspectingStatuses;
}
