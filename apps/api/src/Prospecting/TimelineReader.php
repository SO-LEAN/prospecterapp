<?php

declare(strict_types=1);

namespace App\Prospecting;

use App\Prospecting\Presenter\TimelinePresenter;
use App\Prospecting\Resource\TimelineResource;
use App\Security\User;
use Prospecter\Core\Prospecting\Application\Timeline\KeptTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\ViewTimeline\ViewTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\ViewUpcomingExchanges\ViewUpcomingExchanges;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads a contact's timeline as the API shows it: what has happened so far, or what is to come. The core's query reads
 * it, and a presenter built for the call presents it (ADR 0085). A command returns nothing, so a controller calls this
 * reader after the command to answer with the fresh resource.
 */
final readonly class TimelineReader
{
    public function __construct(
        #[Target]
        private QueryHandler $viewTimeline,
        #[Target]
        private QueryHandler $viewUpcomingExchanges,
        private TimelineResourceFactory $timelines,
        private CampaignNames $campaignNames,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Campaigns names the campaigns of the slice's exchanges, once Prospecting has read them (ADR 0217).
     */
    public function read(User $reader, string $contactId, ?string $after = null): TimelineResource
    {
        $kept = new KeptTimeline();
        $query = new ViewTimeline(prospectorId: $reader->memberId(), personId: $contactId, asOf: $this->clock->now(), after: $after);
        $this->viewTimeline->__invoke($query, $kept);
        $presenter = TimelinePresenter::ofThePast($contactId, $this->timelines, $query, $this->campaignNames->of($reader->accountId(), $kept->timeline->campaignIds()));
        $presenter->present($kept->timeline);

        return $presenter->resource;
    }

    public function readUpcoming(string $prospector, string $contactId, ?string $after = null): TimelineResource
    {
        $query = new ViewUpcomingExchanges(prospectorId: $prospector, personId: $contactId, asOf: $this->clock->now(), after: $after);
        $presenter = TimelinePresenter::ofWhatIsToCome($contactId, $this->timelines, $query);
        $this->viewUpcomingExchanges->__invoke($query, $presenter);

        return $presenter->resource;
    }
}
