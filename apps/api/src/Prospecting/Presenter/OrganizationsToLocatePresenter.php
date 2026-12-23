<?php

declare(strict_types=1);

namespace App\Prospecting\Presenter;

use App\Prospecting\Input\OrganizationListQuery;
use App\Prospecting\Resource\OrganizationsToLocateLinksResource;
use App\Prospecting\Resource\OrganizationSummaryResource;
use App\Security\IntentLinks;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\Organization\ListOrganizationsToLocate\ListOrganizationsToLocateOutput;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganizationPage;

final class OrganizationsToLocatePresenter implements ListOrganizationsToLocateOutput
{
    /**
     * @var list<OrganizationSummaryResource>
     */
    public private(set) array $items;
    public private(set) OrganizationsToLocateLinksResource $links;

    public function __construct(private readonly ImageResourceFactory $imageResourceFactory, private readonly Links $linkFactory, private readonly IntentLinks $intentLinks)
    {
    }

    public function present(FoundOrganizationPage $page): void
    {
        $summaries = OrganizationPagePresenter::offeringTheirCommands($this->imageResourceFactory, $this->linkFactory, $this->intentLinks, new OrganizationListQuery());
        $summaries->present($page);
        $this->items = $summaries->resource->items;
        $this->links = new OrganizationsToLocateLinksResource(
            $this->linkFactory->to('api_organizations_to_locate'),
            null === $page->next ? null : $this->linkFactory->to('api_organizations_to_locate', ['after' => $page->next]),
        );
    }
}
