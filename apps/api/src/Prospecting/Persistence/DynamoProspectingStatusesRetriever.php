<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use Prospecter\Core\Prospecting\Application\Facts\ProspectingStatuses;
use Prospecter\Core\Prospecting\Application\FollowUpSheet;
use Prospecter\Core\Prospecting\Application\Port\ContactFollowUpRetriever;
use Prospecter\Core\Prospecting\Application\Port\ProspectingStatusesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the organizations' follow-ups by their keys in their account's partition, in one batch, from the items that
 * `DynamoFollowUpRepository` writes, then the contacts' follow-ups through `DynamoContactFollowUpRetriever`. It restores
 * neither (ADR 0088).
 */
final readonly class DynamoProspectingStatusesRetriever implements ProspectingStatusesRetriever
{
    public function __construct(#[Target] private Table $prospectingTable, private ContactFollowUpRetriever $contactFollowUps)
    {
    }

    /**
     * @param list<OrganizationId> $organizations
     * @param list<ContactId>      $contacts
     */
    public function of(AccountId $accountId, array $organizations, array $contacts): ProspectingStatuses
    {
        $partition = FollowUpKeys::ofAccount($accountId->value);
        $items = $this->prospectingTable->items(array_map(static fn (OrganizationId $organization): array => [$partition, FollowUpKeys::organization($organization->value)], $organizations));

        return new ProspectingStatuses(array_map(static fn (array $item): FollowUpSheet => FollowUpDocument::sheet($item['followUp']), $items), $this->contactFollowUps->ofContacts($accountId, $contacts));
    }
}
