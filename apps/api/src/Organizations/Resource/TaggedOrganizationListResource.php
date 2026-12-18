<?php

declare(strict_types=1);

namespace App\Organizations\Resource;

use App\Prospecting\Resource\OrganizationPageLinksResource;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * A slice of the organizations that carry every chosen tag, each with its tags, and how many carry them in all.
 */
final readonly class TaggedOrganizationListResource
{
    /**
     * @param list<OrganizationInListResource> $items
     */
    public function __construct(
        public array $items,
        #[OA\Property(description: 'How many organizations carry every chosen tag, across all the slices', example: 12)]
        public int $found,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public OrganizationPageLinksResource $links,
    ) {
    }
}
