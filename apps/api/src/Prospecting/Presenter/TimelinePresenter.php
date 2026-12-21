<?php

declare(strict_types=1);

namespace App\Prospecting\Presenter;

use App\Prospecting\Resource\ExchangeResource;
use App\Prospecting\Resource\TimelineResource;
use App\Prospecting\TimelineResourceFactory;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\Timeline;
use Prospecter\Core\Prospecting\Application\Timeline\TimelineOutput;
use Prospecter\Core\Prospecting\Application\Timeline\ViewTimeline\ViewTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\ViewUpcomingExchanges\ViewUpcomingExchanges;

/**
 * Presents a slice of a contact's timeline, with a link for each intention the prospector may carry out on it. Each
 * exchange offers what its state allows its reader at the query's moment. The past timeline names its exchanges'
 * campaigns as Campaigns named them for this call. It is built for one call and keeps the resource (ADR 0085).
 */
final class TimelinePresenter implements TimelineOutput
{
    private const array ROUTES = ['api_contacts_timeline', 'api_contacts_note_exchange', 'api_contacts_plan_exchange'];
    private const array UPCOMING_ROUTES = ['api_contacts_upcoming_exchanges', 'api_contacts_note_exchange', 'api_contacts_plan_exchange'];

    public private(set) TimelineResource $resource;

    /**
     * @param array{string, string, string} $routes        the list's route, the route that logs an exchange and the route that plans one
     * @param array<string, string>         $campaignNames by campaign id
     */
    private function __construct(
        private readonly array $routes,
        private readonly string $contactId,
        private readonly TimelineResourceFactory $timelineResourceFactory,
        private readonly string $readerId,
        private readonly \DateTimeImmutable $at,
        private readonly array $campaignNames = [],
    ) {
    }

    /**
     * @param array<string, string> $campaignNames by campaign id, as Campaigns names them (`CampaignNames`)
     */
    public static function ofThePast(string $contactId, TimelineResourceFactory $timelines, ViewTimeline $query, array $campaignNames): self
    {
        return new self(self::ROUTES, $contactId, $timelines, $query->prospectorId, $query->asOf, $campaignNames);
    }

    public static function ofWhatIsToCome(string $contactId, TimelineResourceFactory $timelines, ViewUpcomingExchanges $query): self
    {
        return new self(self::UPCOMING_ROUTES, $contactId, $timelines, $query->prospectorId, $query->asOf);
    }

    public function present(Timeline $timeline): void
    {
        $this->resource = new TimelineResource(
            items: array_map(fn (ExchangeInTimeline $exchange): ExchangeResource => $this->timelineResourceFactory->createExchange($exchange, $exchange->possibleIntentsFor($this->readerId, $this->at), $this->campaignNames), $timeline->exchanges),
            links: $this->timelineResourceFactory->createLinks($this->routes, ['id' => $this->contactId], $timeline, $this->readerId),
        );
    }
}
