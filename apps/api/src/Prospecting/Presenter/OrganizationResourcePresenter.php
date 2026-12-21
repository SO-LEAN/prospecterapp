<?php

declare(strict_types=1);

namespace App\Prospecting\Presenter;

use App\Prospecting\Persistence\OrganizationRevisions;
use App\Prospecting\Resource\OrganizationContactDetailsResource;
use App\Prospecting\Resource\OrganizationLinksResource;
use App\Prospecting\Resource\OrganizationResource;
use App\Prospecting\Resource\PossibleDuplicateLinksResource;
use App\Prospecting\Resource\PossibleDuplicateResource;
use App\Security\IntentLinks;
use App\Security\User;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use App\Shared\Resource\AddressResource;
use App\Shared\Resource\LegalIdentityResource;
use App\Shared\Resource\LinkResource;
use App\Shared\Resource\LocationResource;
use Prospecter\Core\Prospecting\Application\Organization\ViewOrganization\ViewOrganizationOutput;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\Prospecting\Application\PossibleDuplicate;

/**
 * Presents an organization with a link for each intention that its state allows and the signed-in member may carry
 * out (`IntentLinks`, ADR 0081). It also links its timeline (ADR 0076). Removing a contact concerns one contact, so its
 * link is on each contact of GET /api/organizations/{id}/contacts. Likewise, the link that states it is not a duplicate
 * is on each possible duplicate. Each link names its intention, its route, and the role its controller requires beyond
 * reaching the organization. The presenter is built for one call and keeps the resource (ADR 0085).
 */
final class OrganizationResourcePresenter implements ViewOrganizationOutput
{
    /**
     * @var array<string, array{intent: string, route: string, role: ?string}>
     */
    private const array ROUTES = [
        'reviseLegalIdentity' => ['intent' => 'ReviseLegalIdentity', 'route' => 'api_organizations_revise_legal_identity', 'role' => null],
        'searchEstablishments' => ['intent' => 'ReviseLegalIdentity', 'route' => 'api_organizations_establishments', 'role' => null],
        'compareWithDirectory' => ['intent' => 'ReviseFromDirectory', 'route' => 'api_organizations_directory_comparison', 'role' => null],
        'reviseFromDirectory' => ['intent' => 'ReviseFromDirectory', 'route' => 'api_organizations_revise_from_directory', 'role' => null],
        'changeContactDetails' => ['intent' => 'ChangeContactDetails', 'route' => 'api_organizations_change_contact_details', 'role' => null],
        'relocate' => ['intent' => 'Relocate', 'route' => 'api_organizations_relocate', 'role' => null],
        'writeObservations' => ['intent' => 'WriteObservations', 'route' => 'api_organizations_write_observations', 'role' => null],
        'attachToHolding' => ['intent' => 'AttachToHolding', 'route' => 'api_organizations_attach_to_holding', 'role' => null],
        'detachFromHolding' => ['intent' => 'DetachFromHolding', 'route' => 'api_organizations_detach_from_holding', 'role' => null],
        'changeLogo' => ['intent' => 'ChangeLogo', 'route' => 'api_organizations_change_logo', 'role' => null],
        'removeLogo' => ['intent' => 'RemoveLogo', 'route' => 'api_organizations_remove_logo', 'role' => null],
        'addContact' => ['intent' => 'AddContact', 'route' => 'api_organizations_add_contact', 'role' => User::PERSONAL_DATA],
    ];

    /**
     * Every member who reaches the organization reads its timeline, its tags and its opportunities, and tags it (ADR 0138,
     * 0263). Logging an exchange in it needs the right to manage personal data. So does reading its to-dos, because
     * their text may hold some (ADR 0113).
     *
     * @var array<string, array{route: string, role: ?string}>
     */
    private const array TIMELINE_ROUTES = [
        'exchanges' => ['route' => 'api_organizations_timeline', 'role' => null],
        'noteExchange' => ['route' => 'api_organizations_note_exchange', 'role' => User::PERSONAL_DATA],
        'toDos' => ['route' => 'api_organizations_to_dos', 'role' => User::PERSONAL_DATA],
        'tags' => ['route' => 'api_organizations_tags', 'role' => null],
        'tag' => ['route' => 'api_organizations_tag', 'role' => null],
        'opportunities' => ['route' => 'api_organizations_opportunities', 'role' => null],
    ];

    public private(set) OrganizationResource $resource;

    /**
     * @param \DateTimeImmutable $at the moment of reading, at which the organization's temperature is read
     */
    public function __construct(private readonly ImageResourceFactory $imageResourceFactory, private readonly Links $links, private readonly IntentLinks $intentLinks, private readonly OrganizationRevisions $revisions, private readonly \DateTimeImmutable $at)
    {
    }

    public function present(OrganizationSheet $organization): void
    {
        $this->resource = $this->resourceOf($organization);
    }

    private function resourceOf(OrganizationSheet $response): OrganizationResource
    {
        return new OrganizationResource(
            id: $response->id,
            name: $response->fullName,
            legalIdentity: new LegalIdentityResource($response->corporateName, $response->form, $response->type, $response->siret),
            contactDetails: OrganizationContactDetailsResource::of($response),
            address: AddressResource::orNone($response->street, $response->postalCode, $response->city, $response->country),
            location: LocationResource::orNone($response->latitude, $response->longitude),
            observations: $response->observations,
            logo: $this->imageResourceFactory->create($response->logo?->url),
            holdingId: $response->holdingId,
            contactIds: $response->contactIds,
            createdAt: $response->createdAt,
            modifiedAt: $response->modifiedAt,
            links: $this->linksOf($response),
            possibleDuplicates: array_map(fn (PossibleDuplicate $duplicate): PossibleDuplicateResource => $this->possibleDuplicateOf($response, $duplicate), $response->possibleDuplicates),
            createdByAnAI: $response->createdByAnAI,
            revision: $this->revisions->lastRead($response->id),
            prospectingStatus: $response->prospectingStatus(),
            temperature: $response->temperatureAt($this->at),
        );
    }

    /**
     * Stating that the organization is not a duplicate concerns one possible duplicate, so its link is on each of
     * them.
     */
    private function possibleDuplicateOf(OrganizationSheet $response, PossibleDuplicate $duplicate): PossibleDuplicateResource
    {
        return new PossibleDuplicateResource($duplicate->id, $duplicate->fullName, new PossibleDuplicateLinksResource(
            $this->links->to('api_organizations_show', ['id' => $duplicate->id]),
            $this->intentLinks->shows('DismissPossibleDuplicate', $response->possibleIntents) ? $this->links->to('api_organizations_dismiss_possible_duplicate', ['id' => $response->id, 'duplicateId' => $duplicate->id]) : null,
        ));
    }

    private function linksOf(OrganizationSheet $response): OrganizationLinksResource
    {
        $id = ['id' => $response->id];
        $granted = [
            ...array_map(
                static fn (array $link): string => $link['route'],
                array_filter(self::ROUTES, fn (array $link): bool => $this->intentLinks->shows($link['intent'], $response->possibleIntents, $link['role'])),
            ),
            ...array_map(
                static fn (array $link): string => $link['route'],
                array_filter(self::TIMELINE_ROUTES, fn (array $link): bool => $this->intentLinks->holds($link['role'])),
            ),
            ...($this->mayStopProspecting($response) ? ['stopProspecting' => 'api_organizations_stop_prospecting'] : []),
        ];

        return new OrganizationLinksResource(
            $this->links->to('api_organizations_show', $id),
            ...array_map(fn (string $route): LinkResource => $this->links->to($route, $id), $granted),
            openOpportunity: $this->links->to('api_opportunities_open'),
        );
    }

    /**
     * Stopping prospecting an organization erases its contacts. So while it has contacts, the member needs the right to
     * manage them. Its controller checks it too.
     */
    private function mayStopProspecting(OrganizationSheet $response): bool
    {
        return $this->intentLinks->shows('StopProspecting', $response->possibleIntents, [] === $response->contactIds ? null : User::PERSONAL_DATA);
    }
}
