<?php

declare(strict_types=1);

namespace App\Organizations;

use App\Organizations\Resource\OrganizationInListResource;
use App\Organizations\Resource\OrganizationListResource;
use App\Organizations\Resource\TagsOfOrganizationResource;
use App\Prospecting\Presenter\OrganizationPagePresenter;
use App\Prospecting\Resource\OrganizationSummaryResource;
use App\Security\IntentLinks;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\SearchProspectedOrganizations;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

/**
 * Composes a slice of the organizations a member's account prospects (ADR 0217), found by the start of their corporate
 * name or of their email. Prospecting finds and sums them up, and Campaigns gives the tags each one carries, joined by
 * the organizations' ids. The endpoint and the MCP tool answer with it.
 */
final readonly class OrganizationSearchComposition
{
    public function __construct(
        private QueryHandler $searchProspectedOrganizations,
        private TagsOfOrganizations $tagsOfOrganizations,
        private ImageResourceFactory $imageResourceFactory,
        private Links $links,
        private IntentLinks $intentLinks,
    ) {
    }

    public function search(string $memberId, string $query, ?string $after): OrganizationListResource
    {
        $presenter = OrganizationPagePresenter::offeringTheirCommands($this->imageResourceFactory, $this->links, $this->intentLinks, $query);
        $this->searchProspectedOrganizations->__invoke(new SearchProspectedOrganizations($memberId, $query, $after), $presenter);
        $summaries = $presenter->resource->items;
        $tags = $this->tagsOfOrganizations->read($memberId, array_map(static fn (OrganizationSummaryResource $summary): string => $summary->id, $summaries));

        return new OrganizationListResource(
            array_map(static fn (OrganizationSummaryResource $summary): OrganizationInListResource => OrganizationInListResource::of($summary, $tags[$summary->id] ?? TagsOfOrganizationResource::none()), $summaries),
            $presenter->resource->links,
        );
    }
}
