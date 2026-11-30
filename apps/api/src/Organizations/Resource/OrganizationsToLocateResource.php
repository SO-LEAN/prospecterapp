<?php

declare(strict_types=1);

namespace App\Organizations\Resource;

use App\Prospecting\Resource\OrganizationsToLocateLinksResource;
use App\Prospecting\Resource\OrganizationSummaryResource;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * A slice of the organizations the map cannot place, newest first (ADR 0049), with how many there are. The `next`
 * link leads to the next slice.
 */
final readonly class OrganizationsToLocateResource
{
    /**
     * @param list<OrganizationSummaryResource> $items
     */
    public function __construct(
        #[OA\Property(description: 'How many organizations the account prospects without a geo point, as Reporting counts them')]
        public int $count,
        public array $items,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public OrganizationsToLocateLinksResource $links,
    ) {
    }
}
