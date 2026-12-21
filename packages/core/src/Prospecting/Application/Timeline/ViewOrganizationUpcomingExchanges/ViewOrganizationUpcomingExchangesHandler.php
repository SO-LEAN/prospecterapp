<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline\ViewOrganizationUpcomingExchanges;

use Prospecter\Core\Prospecting\Application\Port\TimelineRetriever;
use Prospecter\Core\Prospecting\Application\Timeline\TimelineOutput;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The exchanges to come with the organization and its contacts, read whole. The client reads what the timeline and
 * each exchange offer the query's reader at its moment.
 */
final readonly class ViewOrganizationUpcomingExchangesHandler implements QueryHandler
{
    public function __construct(
        private TimelineRetriever $timelineRetriever,
        private Prospectors $prospectors,
    ) {
    }

    public function __invoke(ViewOrganizationUpcomingExchanges $query, TimelineOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));

        $output->present($this->timelineRetriever->upcomingInOrganization(new OrganizationId($query->organizationId), $prospector, $query->asOf, $query->after, $query->max));
    }
}
