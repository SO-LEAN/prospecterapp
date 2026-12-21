<?php

declare(strict_types=1);

namespace App\Prospecting\Presenter;

use App\Prospecting\Resource\FollowUpExchangeResource;
use App\Prospecting\Resource\OrganizationToFollowUpLinksResource;
use App\Prospecting\Resource\OrganizationToFollowUpResource;
use App\Prospecting\Resource\WhoToFollowUpLinksResource;
use App\Prospecting\Resource\WhoToFollowUpResource;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\FollowUpSheet;
use Prospecter\Core\Prospecting\Application\Organization\AccountFollowUps;
use Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp\ViewWhoToFollowUpOutput;

/**
 * Presents the organizations to follow up at the query's moment and threshold, each linking its page. Every prospector
 * reads an organization's page, so the link needs no role. It is built for one call and keeps the resource (ADR 0085).
 */
final class WhoToFollowUpPresenter implements ViewWhoToFollowUpOutput
{
    public private(set) WhoToFollowUpResource $resource;

    /**
     * @param array<string, string> $asked        the query string the answer's links keep
     * @param int                   $quietForDays the days without an exchange held after which an organization without
     *                                            a next step is to follow up
     */
    public function __construct(private readonly Links $links, private readonly array $asked, private readonly \DateTimeImmutable $at, private readonly int $quietForDays)
    {
    }

    public function present(AccountFollowUps $followUps): void
    {
        $this->resource = new WhoToFollowUpResource(
            $this->quietForDays,
            array_map(fn (FollowUpSheet $followUp): OrganizationToFollowUpResource => $this->organizationOf($followUps, $followUp), $followUps->toFollowUpAt($this->at, $this->quietForDays)),
            new WhoToFollowUpLinksResource($this->links->to('api_me_organizations_to_follow_up', $this->asked)),
        );
    }

    private function organizationOf(AccountFollowUps $followUps, FollowUpSheet $followUp): OrganizationToFollowUpResource
    {
        return new OrganizationToFollowUpResource(
            $followUp->organizationId,
            $followUps->nameOf($followUp),
            $followUps->reasonToFollowUp($followUp, $this->at, $this->quietForDays),
            $followUp->quietDaysAsOf($this->at),
            FollowUpExchangeResource::orNone($followUp->lastExchangeAt, $followUp->lastExchangeChannel),
            $followUp->missedCallAt?->format(\DateTimeInterface::ATOM),
            new OrganizationToFollowUpLinksResource($this->links->to('api_organizations_show', ['id' => $followUp->organizationId])),
        );
    }
}
