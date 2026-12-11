<?php

declare(strict_types=1);

namespace App\Prospecting\Presenter;

use App\Prospecting\Input\OrganizationListQuery;
use App\Prospecting\Resource\OrganizationSummaryResource;
use App\Security\IntentLinks;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\Organization\SumUpOrganizations\SumUpOrganizationsOutput;

/**
 * Presents organizations another context found, each one summed up as the list sums it up, with what the member may
 * do with it. It is built for one call and keeps what it presents (ADR 0085).
 */
final class OrganizationSummariesPresenter implements SumUpOrganizationsOutput
{
    /**
     * @var list<OrganizationSummaryResource>
     */
    public private(set) array $items = [];

    public function __construct(private readonly ImageResourceFactory $imageResourceFactory, private readonly Links $links, private readonly IntentLinks $intentLinks)
    {
    }

    public function present(array $organizations): void
    {
        $this->items = OrganizationPagePresenter::offeringTheirCommands($this->imageResourceFactory, $this->links, $this->intentLinks, new OrganizationListQuery())->summarized($organizations);
    }
}
