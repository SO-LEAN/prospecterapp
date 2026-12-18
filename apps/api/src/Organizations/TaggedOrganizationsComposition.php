<?php

declare(strict_types=1);

namespace App\Organizations;

use App\Organizations\Resource\TaggedOrganizationListResource;
use App\Prospecting\Input\TaggedOrganizationListQuery;
use App\Prospecting\Presenter\OrganizationPagePresenter;
use App\Security\IntentLinks;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\SearchProspectedOrganizations;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes the organizations that carry every chosen tag (ADR 0217). Prospecting finds them, asking Campaigns which
 * carry the tags. It then filters, orders, counts, slices and follows them up, as it does for a search by text.
 * Campaigns gives each one's tags.
 */
final readonly class TaggedOrganizationsComposition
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

    public function search(string $memberId, TaggedOrganizationListQuery $query): TaggedOrganizationListResource
    {
        $presenter = OrganizationPagePresenter::ofTheTags($this->imageResourceFactory, $this->links, $this->intentLinks, $query);
        $this->searchProspectedOrganizations->__invoke(new SearchProspectedOrganizations(
            prospectorId: $memberId,
            asOf: $this->clock->now(),
            after: $query->after,
            order: $query->order,
            withoutNextStep: $query->withoutNextStep,
            statuses: $query->statuses(),
            temperatures: $query->temperatures(),
            tags: $query->chosen(),
        ), $presenter);

        return new TaggedOrganizationListResource($this->organizationsInList->of($memberId, $presenter->resource->items), $presenter->found ?? 0, $presenter->resource->links);
    }
}
