<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Facts\ProspectingStatuses;
use Prospecter\Core\Prospecting\Application\Port\ProspectingStatusesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the organizations' and the contacts' follow-ups that the in-memory repositories saved, as the adapter reads
 * them from their items.
 */
final readonly class InMemoryProspectingStatusesRetriever implements ProspectingStatusesRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    /**
     * @param list<OrganizationId> $organizations
     * @param list<ContactId>      $contacts
     */
    public function of(AccountId $accountId, array $organizations, array $contacts): ProspectingStatuses
    {
        $followUps = array_filter(array_map(fn (OrganizationId $organization): ?FollowUp => $this->database->followUp($accountId, $organization), $organizations));

        return new ProspectingStatuses(array_values(array_map(FollowUpSheets::of(...), $followUps)), new InMemoryContactFollowUpRetriever($this->database)->ofContacts($accountId, $contacts));
    }
}
