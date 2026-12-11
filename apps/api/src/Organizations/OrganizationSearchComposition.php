<?php

declare(strict_types=1);

namespace App\Organizations;

use App\Organizations\Resource\OrganizationListResource;
use App\Prospecting\Input\OrganizationListQuery;
use App\Prospecting\Presenter\OrganizationPagePresenter;
use App\Security\IntentLinks;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\SearchProspectedOrganizations;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes a slice of the organizations a member's account prospects (ADR 0217), found by the start of their corporate
 * name or of their email, in the order asked for. Prospecting finds and sums them up, and Campaigns gives the tags each one carries, joined by
 * the organizations' ids. The endpoint and the MCP tool answer with it.
 */
final readonly class OrganizationSearchComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $searchProspectedOrganizations,
        private OrganizationsInList $organizationsInList,
        private ImageResourceFactory $imageResourceFactory,
        private Links $links,
        private IntentLinks $intentLinks,
        private ClockInterface $clock,
    ) {
    }

    public function search(string $memberId, OrganizationListQuery $query): OrganizationListResource
    {
        $presenter = OrganizationPagePresenter::offeringTheirCommands($this->imageResourceFactory, $this->links, $this->intentLinks, $query);
        $this->searchProspectedOrganizations->__invoke(new SearchProspectedOrganizations(
            prospectorId: $memberId,
            asOf: $this->clock->now(),
            query: $query->q,
            after: $query->after,
            order: $query->order,
            withoutNextStep: $query->withoutNextStep,
        ), $presenter);

        return new OrganizationListResource($this->organizationsInList->of($memberId, $presenter->resource->items), $presenter->resource->links);
    }
}
