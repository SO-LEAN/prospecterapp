<?php

declare(strict_types=1);

namespace App\Connectors\Resource;

use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

final readonly class ConnectionsResource
{
    /**
     * @param list<ConnectionResource> $connections
     */
    public function __construct(
        public array $connections,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public ConnectionsLinksResource $links,
    ) {
    }
}
