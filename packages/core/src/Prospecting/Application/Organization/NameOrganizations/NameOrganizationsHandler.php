<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\NameOrganizations;

use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganization;
use Prospecter\Core\Prospecting\Application\Port\OrganizationSummaryRetriever;
use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\NameOrganizations;
use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\NameOrganizationsOutput;
use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\NameOrganizationsService;
use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\OrganizationNameResponse;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class NameOrganizationsHandler implements QueryHandler, NameOrganizationsService
{
    public function __construct(private OrganizationSummaryRetriever $organizationSummaryRetriever)
    {
    }

    public function __invoke(NameOrganizations $query, NameOrganizationsOutput $output): void
    {
        $organizations = array_map(static fn (string $id): OrganizationId => new OrganizationId($id), $query->organizationIds);

        $output->present(array_map(
            static fn (FoundOrganization $organization): OrganizationNameResponse => new OrganizationNameResponse($organization->id, $organization->fullName),
            $this->organizationSummaryRetriever->summariesOf(new AccountId($query->accountId), $organizations),
        ));
    }
}
