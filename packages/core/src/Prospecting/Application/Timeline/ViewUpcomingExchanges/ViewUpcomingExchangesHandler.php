<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline\ViewUpcomingExchanges;

use Prospecter\Core\Prospecting\Application\Port\TimelineRetriever;
use Prospecter\Core\Prospecting\Application\Timeline\TimelineOutput;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewUpcomingExchangesHandler implements QueryHandler
{
    public function __construct(
        private TimelineRetriever $timelineRetriever,
        private Prospectors $prospectors,
    ) {
    }

    public function __invoke(ViewUpcomingExchanges $query, TimelineOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $contact = new ContactId($query->personId);

        $output->present($this->timelineRetriever->upcomingWithContact($contact, $prospector, $query->asOf, $query->after, $query->max));
    }
}
