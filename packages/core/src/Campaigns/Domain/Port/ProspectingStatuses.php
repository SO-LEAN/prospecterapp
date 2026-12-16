<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Port;

use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Port: where an account stands with its organizations and its contacts (ADR 0045, 0089). It asks Prospecting, the only
 * source of the statuses, through its published service `ConsultProspectingStatusesService`.
 */
interface ProspectingStatuses
{
    /**
     * @param list<OrganizationId> $organizations
     *
     * @return array<string, ProspectingStatus> by organization id, for every organization asked
     */
    public function ofOrganizations(AccountId $accountId, array $organizations): array;

    /**
     * @param list<ContactId> $contacts
     *
     * @return array<string, ProspectingStatus> by contact id, for every contact asked
     */
    public function ofContacts(AccountId $accountId, array $contacts): array;
}
