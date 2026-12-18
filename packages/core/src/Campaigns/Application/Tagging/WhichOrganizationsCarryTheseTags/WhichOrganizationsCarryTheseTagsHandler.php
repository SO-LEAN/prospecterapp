<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\WhichOrganizationsCarryTheseTags;

use Prospecter\Core\Campaigns\Application\Port\OrganizationTagSources;
use Prospecter\Core\Campaigns\Application\Port\TaggedOrganizationsRetriever;
use Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags\WhichOrganizationsCarryTheseTags;
use Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags\WhichOrganizationsCarryTheseTagsOutput;
use Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags\WhichOrganizationsCarryTheseTagsService;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\TagSelection;
use Prospecter\Core\Campaigns\Domain\Service\TaggableHolders;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The organizations an account prospects that carry every chosen tag (ADR 0142). Tags are not personal data. An
 * organization that Prospecting no longer counts as prospected is left out, even before the reaction to it forgets its
 * tags.
 */
final readonly class WhichOrganizationsCarryTheseTagsHandler implements QueryHandler, WhichOrganizationsCarryTheseTagsService
{
    public function __construct(
        private TaggedOrganizationsRetriever $taggedOrganizationsRetriever,
        private TaggableHolders $holders,
    ) {
    }

    public function __invoke(WhichOrganizationsCarryTheseTags $query, WhichOrganizationsCarryTheseTagsOutput $output): void
    {
        $selection = TagSelection::of($query->tags);
        $accountId = new AccountId($query->accountId);
        $carrying = array_filter($this->taggedOrganizationsRetriever->sourcesOfEveryOrganization($accountId), static fn (OrganizationTagSources $organization): bool => $selection->isAllAmong($organization->carried()));

        $output->present($this->stillProspected(array_column($carrying, 'organizationId'), $accountId));
    }

    /**
     * @param list<string> $organizationIds
     *
     * @return list<string>
     */
    private function stillProspected(array $organizationIds, AccountId $accountId): array
    {
        $prospected = $this->holders->prospectedAmong($accountId, array_map(static fn (string $id): OrganizationId => new OrganizationId($id), $organizationIds));

        return array_map(static fn (OrganizationId $organization): string => $organization->value, $prospected);
    }
}
