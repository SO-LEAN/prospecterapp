<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

use App\Shared\Resource\ImageResource;
use App\Shared\Resource\LocationResource;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

final readonly class OrganizationSummaryResource
{
    /**
     * @param list<PossibleDuplicateResource> $possibleDuplicates the account's organizations that it resembles
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $postalCode,
        public ?string $city,
        public ?string $country,
        public ?LocationResource $location,
        public ?ImageResource $logo,
        public array $possibleDuplicates,
        #[OA\Property(description: 'How many contacts the organization has')]
        public int $contacts,
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        #[OA\Property(nullable: false, description: 'Where my account stands with the organization. Given by the organizations list and the dashboard\'s map, once the organization\'s follow-up is kept')]
        public ?FollowUpResource $followUp = null,
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        #[OA\Property(nullable: false, enum: OrganizationResource::PROSPECTING_STATUSES, description: OrganizationResource::PROSPECTING_STATUS_DESCRIPTION.'. Given by the organizations list and the dashboard\'s map, with the follow-up')]
        public ?string $prospectingStatus = null,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        #[OA\Property(nullable: false, description: 'What I may do with the organization. Offered only in the organizations list, not on the dashboard\'s map')]
        public ?OrganizationSummaryLinksResource $links = null,
    ) {
    }
}
