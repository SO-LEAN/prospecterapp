<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SumUpOrganizations;

use Prospecter\Core\Prospecting\Application\Port\OrganizationSummaryRetriever;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Sums up the organizations another context found, such as those that carry chosen tags in Campaigns (ADR 0217). It
 * leaves out an organization the member's account does not prospect.
 */
final readonly class SumUpOrganizationsHandler implements QueryHandler
{
    public function __construct(private OrganizationSummaryRetriever $organizationSummaryRetriever, private Prospectors $prospectors)
    {
    }

    public function __invoke(SumUpOrganizations $query, SumUpOrganizationsOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $organizations = array_map(static fn (string $id): OrganizationId => new OrganizationId($id), $query->organizationIds);

        $output->present($this->organizationSummaryRetriever->summariesOf($prospector->accountId, $organizations));
    }
}
