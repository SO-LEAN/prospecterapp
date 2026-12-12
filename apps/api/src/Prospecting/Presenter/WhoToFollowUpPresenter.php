<?php

declare(strict_types=1);

namespace App\Prospecting\Presenter;

use App\Prospecting\Resource\FollowUpExchangeResource;
use App\Prospecting\Resource\OrganizationToFollowUpLinksResource;
use App\Prospecting\Resource\OrganizationToFollowUpResource;
use App\Prospecting\Resource\WhoToFollowUpLinksResource;
use App\Prospecting\Resource\WhoToFollowUpResource;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\Organization\ConsultWhoToFollowUp\ConsultWhoToFollowUpOutput;
use Prospecter\Core\Prospecting\Application\Organization\ConsultWhoToFollowUp\OrganizationToFollowUp;
use Prospecter\Core\Prospecting\Application\Organization\ConsultWhoToFollowUp\WhoToFollowUp;

/**
 * Presents the organizations to follow up, each linking its page. Every prospector reads an organization's page, so
 * the link needs no role. It is built for one call and keeps the resource (ADR 0085).
 */
final class WhoToFollowUpPresenter implements ConsultWhoToFollowUpOutput
{
    public private(set) WhoToFollowUpResource $resource;

    /**
     * @param array<string, string> $asked the query string the answer's links keep
     */
    public function __construct(private readonly Links $links, private readonly array $asked)
    {
    }

    public function present(WhoToFollowUp $toFollowUp): void
    {
        $this->resource = new WhoToFollowUpResource(
            $toFollowUp->quietForDays,
            array_map($this->organizationOf(...), $toFollowUp->organizations),
            new WhoToFollowUpLinksResource($this->links->to('api_me_organizations_to_follow_up', $this->asked)),
        );
    }

    private function organizationOf(OrganizationToFollowUp $organization): OrganizationToFollowUpResource
    {
        return new OrganizationToFollowUpResource(
            $organization->id,
            $organization->name,
            $organization->reason,
            $organization->quietDays,
            FollowUpExchangeResource::orNone($organization->lastExchangeAt, $organization->lastExchangeChannel),
            $organization->missedCallAt?->format(\DateTimeInterface::ATOM),
            new OrganizationToFollowUpLinksResource($this->links->to('api_organizations_show', ['id' => $organization->id])),
        );
    }
}
