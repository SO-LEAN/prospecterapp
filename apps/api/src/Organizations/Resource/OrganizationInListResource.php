<?php

declare(strict_types=1);

namespace App\Organizations\Resource;

use App\Prospecting\Resource\FollowUpResource;
use App\Prospecting\Resource\OrganizationSummaryLinksResource;
use App\Prospecting\Resource\OrganizationSummaryResource;
use App\Prospecting\Resource\PossibleDuplicateResource;
use App\Shared\Resource\ImageResource;
use App\Shared\Resource\LocationResource;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/** An organization of the list: Prospecting's summary of it and its links, and the tags it carries in Campaigns. */
final readonly class OrganizationInListResource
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
        public TagsOfOrganizationResource $tags,
        #[OA\Property(description: 'How many contacts the organization has')]
        public int $contacts,
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        #[OA\Property(nullable: false, description: 'Where my account stands with the organization. Given by the organizations list and the dashboard\'s map, once the organization\'s follow-up is kept')]
        public ?FollowUpResource $followUp = null,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        #[OA\Property(nullable: false, description: 'What I may do with the organization')]
        public ?OrganizationSummaryLinksResource $links = null,
    ) {
    }

    public static function of(OrganizationSummaryResource $summary, TagsOfOrganizationResource $tags): self
    {
        return new self(
            id: $summary->id,
            name: $summary->name,
            postalCode: $summary->postalCode,
            city: $summary->city,
            country: $summary->country,
            location: $summary->location,
            logo: $summary->logo,
            possibleDuplicates: $summary->possibleDuplicates,
            tags: $tags,
            contacts: $summary->contacts,
            followUp: $summary->followUp,
            links: $summary->links,
        );
    }
}
