<?php

declare(strict_types=1);

namespace App\Organizations;

use App\Organizations\Resource\TaggedOrganizationListResource;
use App\Prospecting\Presenter\OrganizationSummariesPresenter;
use App\Security\IntentLinks;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use Prospecter\Core\Campaigns\Application\Tagging\SearchOrganizationsByTags\SearchOrganizationsByTags;
use Prospecter\Core\Prospecting\Application\Organization\SumUpOrganizations\SumUpOrganizations;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes the organizations that carry every chosen tag (ADR 0217). Campaigns finds them, counts them and links the
 * page. Prospecting then sums them up in the order Campaigns found them, and Campaigns gives the tags each one carries.
 * An organization no longer prospected between the request's reads has no summary, and the list leaves it out.
 */
final readonly class TaggedOrganizationsComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $searchOrganizationsByTags,
        #[Target]
        private QueryHandler $sumUpOrganizations,
        private OrganizationsInList $organizationsInList,
        private ImageResourceFactory $imageResourceFactory,
        private Links $links,
        private IntentLinks $intentLinks,
    ) {
    }

    /**
     * @param list<string> $chosen the tags' names, without their mark
     * @param string       $tags   the chosen tags, as the query names them
     */
    public function search(string $memberId, array $chosen, string $tags, ?string $after): TaggedOrganizationListResource
    {
        $found = new TaggedOrganizationPagePresenter($this->links, $tags);
        $this->searchOrganizationsByTags->__invoke(new SearchOrganizationsByTags($memberId, $chosen, $after), $found);
        $summaries = new OrganizationSummariesPresenter($this->imageResourceFactory, $this->links, $this->intentLinks);
        $this->sumUpOrganizations->__invoke(new SumUpOrganizations($memberId, $found->page->organizationIds), $summaries);

        return new TaggedOrganizationListResource($this->organizationsInList->of($memberId, $summaries->items), $found->page->found, $found->links);
    }
}
