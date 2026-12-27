<?php

declare(strict_types=1);

namespace App\Shared\Resource;

final readonly class ImageResource
{
    public function __construct(
        public string $url,
        public string $smallUrl,
        public string $mediumUrl,
    ) {
    }
}
