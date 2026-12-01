<?php

declare(strict_types=1);

namespace App\Me\Resource;

use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * My prospecting platforms, in my order. A PATCH replaces them as a whole.
 */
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
