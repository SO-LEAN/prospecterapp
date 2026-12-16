<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\PersonalData\Resource\PersonContactDetailsResource;
use App\PersonalData\Resource\PersonNameResource;
use App\Prospecting\Resource\FollowUpExchangeResource;
use App\Prospecting\Resource\OrganizationResource;
use App\Shared\Resource\ImageResource;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * A contact in the list, with the organizations they work for, the tags they carry, the last exchange held with them
 * and where the account stands with them.
 */
final readonly class ContactInListResource
{
    /**
     * @param list<OrganizationOfContactResource> $organizations
     */
    public function __construct(
        public string $id,
        public PersonNameResource $name,
        #[OA\Property(description: 'How to address the contact, x when unknown. It is read unmasked, like their name', enum: ['ms', 'mr', 'x'])]
        public string $title,
        public ?string $jobTitle,
        public PersonContactDetailsResource $contactDetails,
        public bool $masked,
        #[OA\Property(description: 'The contact\'s picture. It is personal data: a reader without the right to read it unmasked gets none')]
        public ?ImageResource $picture,
        public array $organizations,
        public TagsOfContactResource $tags,
        #[OA\Property(description: 'The colleague who holds the contact until they attach them to an organization. Only they deal with the contact until then (ADR 0146). None for an attached contact, or one the reader holds')]
        public ?HolderResource $heldBy,
        #[OA\Property(description: 'The latest exchange with the contact marked done or missed. A past exchange that nobody marked does not count')]
        public ?FollowUpExchangeResource $lastExchange,
        #[OA\Property(enum: ContactResource::PROSPECTING_STATUSES, description: ContactResource::PROSPECTING_STATUS_DESCRIPTION)]
        public string $prospectingStatus,
        #[OA\Property(enum: OrganizationResource::TEMPERATURES, description: ContactResource::TEMPERATURE_DESCRIPTION)]
        public string $temperature,
        #[SerializedName('_links')]
        public ContactInListLinksResource $links,
    ) {
    }
}
