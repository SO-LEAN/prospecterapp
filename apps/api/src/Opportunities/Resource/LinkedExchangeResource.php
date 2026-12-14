<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/** An exchange an opportunity's timeline shows, read through its own link. */
final readonly class LinkedExchangeResource
{
    public function __construct(
        public string $id,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public LinkedExchangeLinksResource $links,
    ) {
    }
}
