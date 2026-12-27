<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Campaigns\Application\Port\TaggedOrganizationsRetriever;
use Prospecter\Core\Campaigns\Application\Port\TagsRetriever;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationFact;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The DynamoDB retriever in the scenarios. It reads every organization of the account whose fact says it is
 * prospected, with what its tags are derived from, as it reads one organization. It reads them oldest first, as the
 * table's `Query` orders the facts by their key, so a search proves that it sorts them itself.
 */
final readonly class InMemoryTaggedOrganizationsRetriever implements TaggedOrganizationsRetriever
{
    public function __construct(private InMemoryDatabase $database, private TagsRetriever $tagsRetriever)
    {
    }

    public function sourcesOfEveryOrganization(AccountId $accountId): array
    {
        $prospected = array_filter($this->database->campaignsFactsOf($accountId->value), static fn (object $fact): bool => $fact instanceof OrganizationFact && $fact->present);
        $organizations = array_map(static fn (OrganizationFact $fact): string => $fact->id->value, $prospected);
        sort($organizations, SORT_STRING);

        return $this->tagsRetriever->sourcesOfOrganizations($accountId, array_map(static fn (string $id): OrganizationId => new OrganizationId($id), $organizations));
    }
}
