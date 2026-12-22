<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Facts\ProspectingStatuses;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the follow-ups an account keeps for some of its organizations and contacts, without restoring them
 * (ADR 0088).
 */
interface ProspectingStatusesRetriever
{
    /**
     * @param list<OrganizationId> $organizations
     * @param list<ContactId>      $contacts
     */
    public function of(AccountId $accountId, array $organizations, array $contacts): ProspectingStatuses;
}
