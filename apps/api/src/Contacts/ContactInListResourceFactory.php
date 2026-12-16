<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\ContactInListLinksResource;
use App\Contacts\Resource\ContactInListResource;
use App\Contacts\Resource\HolderResource;
use App\Contacts\Resource\OrganizationOfContactResource;
use App\Contacts\Resource\TagsOfContactResource;
use App\PersonalData\Resource\PersonContactDetailsResource;
use App\PersonalData\Resource\PersonNameResource;
use App\Prospecting\Resource\FollowUpExchangeResource;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use Prospecter\Core\PersonalData\Application\PersonCard;

/**
 * Builds a contact in a list, with the organizations that name them, the last exchange held with them, where the
 * account stands with them and the link to their card.
 */
final readonly class ContactInListResourceFactory
{
    public function __construct(private Links $links, private ImageResourceFactory $images)
    {
    }

    /**
     * @param list<OrganizationOfContactResource> $organizations
     */
    public function create(PersonCard $contact, array $organizations, TagsOfContactResource $tags, ?HolderResource $heldBy, ?FollowUpExchangeResource $lastExchange, string $prospectingStatus, string $temperature): ContactInListResource
    {
        return new ContactInListResource(
            id: $contact->id,
            name: new PersonNameResource($contact->firstName, $contact->lastName),
            title: $contact->civility,
            jobTitle: $contact->jobTitle,
            contactDetails: PersonContactDetailsResource::of($contact),
            masked: $contact->masked,
            picture: $this->images->create($contact->picture?->url),
            organizations: $organizations,
            tags: $tags,
            heldBy: $heldBy,
            lastExchange: $lastExchange,
            prospectingStatus: $prospectingStatus,
            temperature: $temperature,
            links: new ContactInListLinksResource($this->links->to('api_contacts_show', ['id' => $contact->id])),
        );
    }
}
