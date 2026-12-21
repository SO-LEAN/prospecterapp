<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\OrganizationTimelineLinksResource;
use App\Prospecting\Resource\ExchangeResource;
use App\Prospecting\TimelineResourceFactory;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\Timeline;
use Prospecter\Core\Prospecting\Application\Timeline\TimelineOutput;
use Prospecter\Core\Prospecting\Application\Timeline\ViewExchangesToRedact\ViewExchangesToRedact;
use Prospecter\Core\Prospecting\Application\Timeline\ViewOrganizationTimeline\ViewOrganizationTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\ViewOrganizationUpcomingExchanges\ViewOrganizationUpcomingExchanges;

/**
 * Presents what Prospecting shows of a slice of an organization's timeline, or of its exchanges to redact: each
 * exchange with its links, who took part, by ids, and Prospecting's own links on the timeline. On the timeline and
 * what is to come, each exchange offers what its state allows its reader at the query's moment. A line to redact
 * offers nothing. The past timeline names its exchanges' campaigns as Campaigns named them for this call. One
 * presenter serves one call (ADR 0085, 0217).
 */
final class OrganizationTimelinePresenter implements TimelineOutput
{
    private const array ROUTES = ['api_organizations_timeline', 'api_organizations_note_exchange', 'api_organizations_plan_exchange'];
    private const array UPCOMING_ROUTES = ['api_organizations_upcoming_exchanges', 'api_organizations_note_exchange', 'api_organizations_plan_exchange'];
    private const array TO_REDACT_ROUTES = ['api_organizations_exchanges_to_redact', 'api_organizations_note_exchange', 'api_organizations_plan_exchange'];

    public private(set) Timeline $timeline;

    /** @var array<string, ExchangeResource> by exchange id */
    public private(set) array $exchanges = [];

    public private(set) OrganizationTimelineLinksResource $links;

    /**
     * @param array{string, string, string}              $routes         the list's route, the route that logs an exchange and the route that plans one
     * @param string                                     $organizationId the organization whose timeline it is
     * @param \Closure(ExchangeInTimeline): list<string> $offered        what each exchange offers its reader, by name
     * @param array<string, string>                      $campaignNames  by campaign id
     */
    private function __construct(
        private readonly array $routes,
        private readonly TimelineResourceFactory $timelineResourceFactory,
        private readonly Links $routing,
        private readonly string $organizationId,
        private readonly string $readerId,
        private readonly \Closure $offered,
        private readonly array $campaignNames = [],
    ) {
    }

    /**
     * @param array<string, string> $campaignNames by campaign id, as Campaigns names them (`CampaignNames`)
     */
    public static function ofTheTimeline(TimelineResourceFactory $timelines, Links $links, ViewOrganizationTimeline $query, array $campaignNames): self
    {
        return new self(self::ROUTES, $timelines, $links, $query->organizationId, $query->prospectorId, self::offeredTo($query->prospectorId, $query->asOf), $campaignNames);
    }

    public static function ofWhatIsToCome(TimelineResourceFactory $timelines, Links $links, ViewOrganizationUpcomingExchanges $query): self
    {
        return new self(self::UPCOMING_ROUTES, $timelines, $links, $query->organizationId, $query->prospectorId, self::offeredTo($query->prospectorId, $query->asOf));
    }

    public static function ofTheExchangesToRedact(TimelineResourceFactory $timelines, Links $links, ViewExchangesToRedact $query): self
    {
        return new self(self::TO_REDACT_ROUTES, $timelines, $links, $query->organizationId, $query->prospectorId, static fn (): array => []);
    }

    /**
     * @return \Closure(ExchangeInTimeline): list<string>
     */
    private static function offeredTo(string $readerId, \DateTimeImmutable $at): \Closure
    {
        return static fn (ExchangeInTimeline $exchange): array => $exchange->possibleIntentsFor($readerId, $at);
    }

    public function present(Timeline $timeline): void
    {
        $this->timeline = $timeline;
        $subject = ['id' => $this->organizationId];

        foreach ($timeline->exchanges as $exchange) {
            $this->exchanges[$exchange->id] = $this->timelineResourceFactory->createExchange($exchange, ($this->offered)($exchange), $this->campaignNames);
        }

        $links = $this->timelineResourceFactory->createLinks($this->routes, $subject, $timeline, $this->readerId);
        $this->links = new OrganizationTimelineLinksResource(
            $links->self,
            $links->next,
            $links->noteExchange,
            $links->planExchange,
            0 === $timeline->toRedact ? null : $this->routing->to(self::TO_REDACT_ROUTES[0], $subject),
        );
    }
}
