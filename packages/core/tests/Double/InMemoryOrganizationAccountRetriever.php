<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Organization\OrganizationAccount;
use Prospecter\Core\Prospecting\Application\Organization\OrganizationAccounts;
use Prospecter\Core\Prospecting\Application\Port\OrganizationAccountRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;

/**
 * Reads the account and the email of the organizations that the in-memory repository saved, as the adapter reads them
 * from the organizations' items.
 */
final readonly class InMemoryOrganizationAccountRetriever implements OrganizationAccountRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    /**
     * @param list<OrganizationId> $ids
     */
    public function ofIds(array $ids): OrganizationAccounts
    {
        $found = array_filter(array_map(fn (OrganizationId $id): ?Organization => $this->database->organization($id->value), $ids));

        return new OrganizationAccounts(array_values(array_map(static fn (Organization $organization): OrganizationAccount => new OrganizationAccount($organization->id()->value, $organization->accountId()->value, $organization->contactDetails()->email?->value), $found)));
    }
}
