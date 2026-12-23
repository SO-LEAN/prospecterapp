<?php

declare(strict_types=1);

namespace App\Me\Resource;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class PlatformsResource
{
    /**
     * @param list<PlatformResource> $platforms
     */
    public function __construct(
        public array $platforms,
        #[SerializedName('_links')]
        public PlatformsLinksResource $links,
    ) {
    }
}
