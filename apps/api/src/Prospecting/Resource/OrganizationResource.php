<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

use App\Shared\Resource\AddressResource;
use App\Shared\Resource\ImageResource;
use App\Shared\Resource\LegalIdentityResource;
use App\Shared\Resource\LocationResource;
use App\Shared\Resource\RevisionDescription;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * Each part changes through its own intention: PATCH legal-identity, contact-details, address, observations, holding.
 */
final readonly class OrganizationResource
{
    public const array PROSPECTING_STATUSES = ['neverContacted', 'contacted', 'inConversation', 'client'];
    public const array TEMPERATURES = ['hot', 'warm', 'mild', 'cool', 'cold', 'none'];
    public const string TEMPERATURE_DESCRIPTION = 'How warm the relation is, on the reader\'s clock, never entered: hot while an opportunity is open; then from the last exchange held (a call, a meeting or a video call done, or a message received): warm under 15 days, mild up to 1 month, cool up to 3 months, cold beyond; none without an exchange held';
    public const string PROSPECTING_STATUS_DESCRIPTION = 'Where my account stands with the organization, deduced from its exchanges and its opportunities, never entered: never contacted; contacted, by any exchange; in conversation, once an exchange is held that it sent or that was spoken (a call, a meeting, a video call); client, once an opportunity is won with it';

    /**
     * @param list<string>                    $contactIds         the persons prospected in it. GET /api/organizations/{id}/contacts reads them
     * @param list<PossibleDuplicateResource> $possibleDuplicates the account's organizations that it resembles
     */
    public function __construct(
        public string $id,
        public string $name,
        public LegalIdentityResource $legalIdentity,
        public OrganizationContactDetailsResource $contactDetails,
        public ?AddressResource $address,
        public ?LocationResource $location,
        public ?string $observations,
        public ?ImageResource $logo,
        public ?string $holdingId,
        public array $contactIds,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $modifiedAt,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public OrganizationLinksResource $links,
        public array $possibleDuplicates,
        #[OA\Property(description: ExchangeResource::CREATED_BY_AN_AI_DESCRIPTION)]
        public bool $createdByAnAI,
        #[OA\Property(description: RevisionDescription::OF_A_RECORD)]
        public int $revision,
        #[OA\Property(enum: self::PROSPECTING_STATUSES, description: self::PROSPECTING_STATUS_DESCRIPTION)]
        public string $prospectingStatus,
        #[OA\Property(enum: self::TEMPERATURES, description: self::TEMPERATURE_DESCRIPTION)]
        public string $temperature,
    ) {
    }
}
