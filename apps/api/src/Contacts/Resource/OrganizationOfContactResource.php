<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use App\Shared\Resource\ImageResource;
use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Application\Contact\ConsultOrganizationsOfContacts\OrganizationOfContact;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class OrganizationOfContactResource
{
    public function __construct(
        public string $id,
        public string $name,
        #[OA\Property(description: 'Its logo, to recognize it at a glance. None when it has no logo')]
        public ?ImageResource $logo,
        #[OA\Property(description: 'Its postal code, which tells its school holiday zone. None when its address has none')]
        public ?string $postalCode,
        public ?string $city,
        public ?string $country,
        #[SerializedName('_links')]
        public OrganizationOfContactLinksResource $links,
    ) {
    }

    /**
     * Gives the organization of the contact an exchange is kept for. An exchange with the organization itself has
     * none, and so does a contact who is no longer part of it.
     *
     * @param array<string, list<OrganizationOfContact>> $organizationsOfContacts by contact id
     */
    public static function keptFor(ExchangeInTimeline $exchange, array $organizationsOfContacts, Links $links, ImageResourceFactory $images): ?self
    {
        $kept = null === $exchange->personId ? null : array_find($organizationsOfContacts[$exchange->personId] ?? [], static fn (OrganizationOfContact $organization): bool => in_array($organization->id, $exchange->organizationIds, true));

        return null === $kept ? null : self::of($kept, $links, $images);
    }

    public static function of(OrganizationOfContact $organization, Links $links, ImageResourceFactory $images): self
    {
        return new self($organization->id, $organization->fullName, $images->create($organization->logo?->url), $organization->postalCode, $organization->city, $organization->country, new OrganizationOfContactLinksResource($links->to('api_organizations_show', ['id' => $organization->id])));
    }
}
