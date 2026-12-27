<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\OrganizationProposedResource;
use App\Contacts\Resource\ProposedOrganizationResource;
use App\Prospecting\Resource\OrganizationSummaryLinksResource;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\Contact\ProposeOrganizationToAttach\ProposedOrganization;
use Prospecter\Core\Prospecting\Application\Contact\ProposeOrganizationToAttach\ProposeOrganizationToAttachOutput;

/**
 * The organization always links attaching the contact. Every state of an organization offers it, and the reader
 * already holds the right to manage personal data that this proposal requires (ADR 0146).
 */
final class ProposedOrganizationPresenter implements ProposeOrganizationToAttachOutput
{
    public private(set) ProposedOrganizationResource $resource;

    public function __construct(private readonly Links $links)
    {
    }

    public function present(?ProposedOrganization $organization): void
    {
        $this->resource = new ProposedOrganizationResource(null === $organization ? null : $this->proposed($organization));
    }

    private function proposed(ProposedOrganization $organization): OrganizationProposedResource
    {
        $id = ['id' => $organization->id];

        return new OrganizationProposedResource($organization->id, $organization->name, new OrganizationSummaryLinksResource(
            $this->links->to('api_organizations_show', $id),
            $this->links->to('api_organizations_add_contact', $id),
        ));
    }
}
