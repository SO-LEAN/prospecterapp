<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\WhichOrganizationsCarryTheseTags;

use Prospecter\Core\Campaigns\Application\Port\OrganizationTagSources;
use Prospecter\Core\Campaigns\Application\Port\TaggedOrganizationsRetriever;
use Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags\WhichOrganizationsCarryTheseTags;
use Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags\WhichOrganizationsCarryTheseTagsOutput;
use Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags\WhichOrganizationsCarryTheseTagsService;
use Prospecter\Core\Campaigns\Domain\Model\TagSelection;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class WhichOrganizationsCarryTheseTagsHandler implements QueryHandler, WhichOrganizationsCarryTheseTagsService
{
    public function __construct(private TaggedOrganizationsRetriever $taggedOrganizationsRetriever)
    {
    }

    public function __invoke(WhichOrganizationsCarryTheseTags $query, WhichOrganizationsCarryTheseTagsOutput $output): void
    {
        $selection = TagSelection::of($query->tags);
        $carrying = array_filter($this->taggedOrganizationsRetriever->sourcesOfEveryOrganization(new AccountId($query->accountId)), static fn (OrganizationTagSources $organization): bool => $selection->isAllAmong($organization->carried()));

        $output->present(array_column($carrying, 'organizationId'));
    }
}
