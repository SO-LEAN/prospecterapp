<?php

declare(strict_types=1);

namespace App\Prospecting\Presenter;

use App\Prospecting\Input\OrganizationListQuery;
use App\Prospecting\Resource\FollowUpExchangeResource;
use App\Prospecting\Resource\FollowUpResource;
use App\Prospecting\Resource\OrganizationPageLinksResource;
use App\Prospecting\Resource\OrganizationPageResource;
use App\Prospecting\Resource\OrganizationSummaryLinksResource;
use App\Prospecting\Resource\OrganizationSummaryResource;
use App\Prospecting\Resource\PossibleDuplicateLinksResource;
use App\Prospecting\Resource\PossibleDuplicateResource;
use App\Security\IntentLinks;
use App\Security\User;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use App\Shared\Resource\LocationResource;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundFollowUp;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganization;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganizationPage;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\SearchProspectedOrganizationsOutput;
use Prospecter\Core\Prospecting\Application\PossibleDuplicate;

/**
 * Presents a slice of the organizations that the member's account prospects, each one summed up. The list links what
 * the member may do with each organization. The dashboard's markers link nothing: the map offers no command. It is
 * built for one call and keeps the resource (ADR 0085).
 */
final class OrganizationPagePresenter implements SearchProspectedOrganizationsOutput
{
    public private(set) OrganizationPageResource $resource;

    /**
     * @var array<string, list<string>> the ids of the contacts a search found, by organization id
     */
    public private(set) array $contactsFound = [];

    /**
     * @param ?IntentLinks          $intentLinks what decides each organization's links, null for summaries that offer none
     * @param array<string, string> $listing     the search, the order and the filter, which the list's links keep
     */
    private function __construct(private readonly ImageResourceFactory $imageResourceFactory, private readonly Links $links, private readonly ?IntentLinks $intentLinks, private readonly array $listing)
    {
    }

    public static function offeringTheirCommands(ImageResourceFactory $imageResourceFactory, Links $links, IntentLinks $intentLinks, OrganizationListQuery $query): self
    {
        return new self($imageResourceFactory, $links, $intentLinks, array_filter(['q' => $query->q, 'order' => 'newest' === $query->order ? '' : $query->order, 'withoutNextStep' => $query->withoutNextStep ? '1' : '', 'status' => $query->status, 'temperature' => $query->temperature]));
    }

    public static function asMarkers(ImageResourceFactory $imageResourceFactory, Links $links): self
    {
        return new self($imageResourceFactory, $links, null, []);
    }

    public function present(FoundOrganizationPage $page): void
    {
        $this->contactsFound = array_column(array_map(static fn (FoundOrganization $organization): array => [$organization->id, $organization->contactsFound], $page->organizations), 1, 0);
        $this->resource = new OrganizationPageResource(
            items: $this->summarized($page->organizations),
            links: new OrganizationPageLinksResource(
                $this->links->to('api_organizations_search', $this->listing),
                $this->links->to('api_organizations_start_prospecting'),
                null === $page->next ? null : $this->links->to('api_organizations_search', [...$this->listing, 'after' => $page->next]),
            ),
        );
    }

    /**
     * @param list<FoundOrganization> $organizations
     *
     * @return list<OrganizationSummaryResource>
     */
    #[\NoDiscard]
    public function summarized(array $organizations): array
    {
        return array_map($this->summarize(...), $organizations);
    }

    private function summarize(FoundOrganization $organization): OrganizationSummaryResource
    {
        return new OrganizationSummaryResource(
            id: $organization->id,
            name: $organization->fullName,
            postalCode: $organization->postalCode,
            city: $organization->city,
            country: $organization->country,
            location: LocationResource::orNone($organization->latitude, $organization->longitude),
            logo: $this->imageResourceFactory->create($organization->logo?->url),
            possibleDuplicates: array_map($this->possibleDuplicateOf(...), $organization->possibleDuplicates),
            contacts: $organization->contacts,
            followUp: null === $organization->followUp ? null : self::followUpOf($organization->followUp),
            links: null === $this->intentLinks ? null : $this->linksOf($organization, $this->intentLinks),
        );
    }

    private static function followUpOf(FoundFollowUp $followUp): FollowUpResource
    {
        return new FollowUpResource(
            FollowUpExchangeResource::orNone($followUp->lastExchangeAt, $followUp->lastExchangeChannel),
            FollowUpExchangeResource::orNone($followUp->nextExchangeAt, $followUp->nextExchangeChannel),
            $followUp->openToDos,
            $followUp->nextToDoDueOn,
            $followUp->prospectingStatus,
            $followUp->temperature,
        );
    }

    /**
     * Attaching a contact needs the right to manage personal data. Every state of the organization offers it.
     */
    private function linksOf(FoundOrganization $organization, IntentLinks $intentLinks): OrganizationSummaryLinksResource
    {
        $id = ['id' => $organization->id];

        return new OrganizationSummaryLinksResource(
            $this->links->to('api_organizations_show', $id),
            $intentLinks->holds(User::PERSONAL_DATA) ? $this->links->to('api_organizations_add_contact', $id) : null,
        );
    }

    /**
     * A member states that an organization is not a duplicate from its sheet. The sheet tells whether its state allows
     * it.
     */
    private function possibleDuplicateOf(PossibleDuplicate $duplicate): PossibleDuplicateResource
    {
        return new PossibleDuplicateResource($duplicate->id, $duplicate->fullName, new PossibleDuplicateLinksResource($this->links->to('api_organizations_show', ['id' => $duplicate->id])));
    }
}
