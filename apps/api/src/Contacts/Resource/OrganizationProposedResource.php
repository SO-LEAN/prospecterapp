<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\Prospecting\Resource\OrganizationSummaryLinksResource;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

final readonly class OrganizationProposedResource
{
    public function __construct(
        public string $id,
        public string $name,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public OrganizationSummaryLinksResource $links,
    ) {
    }
}
