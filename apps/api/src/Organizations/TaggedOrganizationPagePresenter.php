<?php

declare(strict_types=1);

namespace App\Organizations;

use App\Organizations\Resource\TaggedOrganizationListLinksResource;
use App\Shared\Links;
use Prospecter\Core\Campaigns\Application\Tagging\SearchOrganizationsByTags\SearchOrganizationsByTagsOutput;
use Prospecter\Core\Campaigns\Application\Tagging\SearchOrganizationsByTags\TaggedOrganizationPage;

/**
 * Presents what Campaigns shows of the organizations that carry every chosen tag: the page it found and counted, and
 * its links. One presenter serves one call (ADR 0085).
 */
final class TaggedOrganizationPagePresenter implements SearchOrganizationsByTagsOutput
{
    public private(set) TaggedOrganizationPage $page;

    public private(set) TaggedOrganizationListLinksResource $links;

    /**
     * @param string $tags the chosen tags, as the query names them
     */
    public function __construct(private readonly Links $routes, private readonly string $tags)
    {
    }

    public function present(TaggedOrganizationPage $page): void
    {
        $this->page = $page;
        $this->links = new TaggedOrganizationListLinksResource(
            $this->routes->to('api_organizations_search_by_tags', ['tags' => $this->tags]),
            $this->routes->to('api_organizations_start_prospecting'),
            null === $page->next ? null : $this->routes->to('api_organizations_search_by_tags', ['tags' => $this->tags, 'after' => $page->next]),
        );
    }
}
