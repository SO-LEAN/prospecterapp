<?php

declare(strict_types=1);

namespace App\Organizations\Resource;

use App\Prospecting\Resource\OrganizationPageLinksResource;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

final readonly class OrganizationListResource
{
    /**
     * @param list<OrganizationInListResource> $items newest first (ADR 0049)
     */
    public function __construct(
        public array $items,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public OrganizationPageLinksResource $links,
    ) {
    }
}
