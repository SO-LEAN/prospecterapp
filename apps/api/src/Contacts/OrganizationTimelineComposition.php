<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\InterlocutorResource;
use App\Contacts\Resource\OrganizationExchangeResource;
use App\Contacts\Resource\OrganizationTimelineResource;
use App\Prospecting\CampaignNames;
use App\Prospecting\Resource\TimelineLinksResource;
use App\Prospecting\TimelineResourceFactory;
use App\Security\IntentLinks;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use Prospecter\Core\Connectors\Application\MailImport\ViewMailCatchUpIntents\ViewMailCatchUpIntents;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\Prospecting\Application\Timeline\KeptOrganizationTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\ViewExchangesToRedact\ViewExchangesToRedact;
use Prospecter\Core\Prospecting\Application\Timeline\ViewOrganizationTimeline\ViewOrganizationTimeline;
use Prospecter\Core\Prospecting\Application\Timeline\ViewOrganizationUpcomingExchanges\ViewOrganizationUpcomingExchanges;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes an organization's timeline (ADR 0076, 0217). Each read is one query of Prospecting, which gives the slice's
 * exchanges and Prospecting's links. On the past timeline, Campaigns names the campaigns the exchanges were logged
 * in, once per slice. PersonalData names the persons the exchanges were with, joined by their ids. Each person may
 * still be the organization's contact, or may be removed or forgotten. On the past timeline, Connectors offers to
 * catch up the e-mails exchanged with the organization itself. The composition copies each piece's links into the
 * timeline's links. A command returns nothing, so a controller calls this composition after it to answer with the
 * fresh resource.
 */
final readonly class OrganizationTimelineComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $viewOrganizationTimeline,
        #[Target]
        private QueryHandler $viewExchangesToRedact,
        #[Target]
        private QueryHandler $viewOrganizationUpcomingExchanges,
        #[Target]
        private QueryHandler $viewMailCatchUpIntents,
        private TimelineResourceFactory $timelines,
        private CampaignNames $campaignNames,
        private PersonsOfAViewComposition $personsOfAView,
        private Links $links,
        private IntentLinks $intentLinks,
        private ClockInterface $clock,
    ) {
    }

    public function read(string $reader, OrganizationSheet $organization, ?string $after = null): OrganizationTimelineResource
    {
        $kept = new KeptOrganizationTimeline();
        $query = new ViewOrganizationTimeline(prospectorId: $reader, organizationId: $organization->id, asOf: $this->clock->now(), after: $after);
        $this->viewOrganizationTimeline->__invoke($query, $kept);
        $timeline = $kept->timeline ?? throw new \LogicException('The organization timeline presented nothing');
        $presenter = OrganizationTimelinePresenter::ofTheTimeline($this->timelines, $this->links, $query, $this->campaignNames->of($organization->accountId, $timeline->timeline->campaignIds()));
        $presenter->present($timeline);
        $mail = new OrganizationMailPresenter($this->links, $this->intentLinks, $organization->id);
        $this->viewMailCatchUpIntents->__invoke(ViewMailCatchUpIntents::ofOrganization($reader, $organization->id), $mail);

        return $this->withItsPersons($reader, $presenter, $mail->links->reimportGmail);
    }

    /**
     * Reads the exchanges to come, the soonest first.
     */
    public function readUpcoming(string $reader, OrganizationSheet $organization, ?string $after = null): OrganizationTimelineResource
    {
        $query = new ViewOrganizationUpcomingExchanges(prospectorId: $reader, organizationId: $organization->id, asOf: $this->clock->now(), after: $after);
        $presenter = OrganizationTimelinePresenter::ofWhatIsToCome($this->timelines, $this->links, $query);
        $this->viewOrganizationUpcomingExchanges->__invoke($query, $presenter);

        return $this->withItsPersons($reader, $presenter);
    }

    /**
     * Reads only the exchanges to redact, whose contact was forgotten (ADR 0079).
     */
    public function readToRedact(string $reader, OrganizationSheet $organization, ?string $after = null): OrganizationTimelineResource
    {
        $query = new ViewExchangesToRedact($reader, $organization->id, $after);
        $presenter = OrganizationTimelinePresenter::ofTheExchangesToRedact($this->timelines, $this->links, $query);
        $this->viewExchangesToRedact->__invoke($query, $presenter);

        return $this->withItsPersons($reader, $presenter);
    }

    private function withItsPersons(string $reader, OrganizationTimelinePresenter $presenter, ?LinkResource $reimportGmail = null): OrganizationTimelineResource
    {
        $organizationTimeline = $presenter->timeline;
        $exchanges = $organizationTimeline->timeline->exchanges;
        $persons = $this->personsOfAView->shownTo($reader, array_values(array_filter(array_map(static fn (ExchangeInTimeline $exchange): ?string => $exchange->personId, $exchanges))));

        return new OrganizationTimelineResource(
            items: array_map(static fn (ExchangeInTimeline $exchange): OrganizationExchangeResource => new OrganizationExchangeResource(
                $presenter->exchanges[$exchange->id],
                null === $exchange->personId
                    ? InterlocutorResource::ofTheOrganization($organizationTimeline->organization)
                    : InterlocutorResource::ofPerson($exchange->personId, $persons->contact($exchange->personId), $exchange->contactPresence),
            ), $exchanges),
            toRedact: $organizationTimeline->timeline->toRedact,
            links: new TimelineLinksResource(
                $presenter->links->self,
                $presenter->links->next,
                $presenter->links->noteExchange,
                $presenter->links->planExchange,
                $presenter->links->toRedact,
                $reimportGmail,
            ),
        );
    }
}
