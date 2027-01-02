<?php

declare(strict_types=1);

namespace App\Booking\Resource;

/** Its card's picture is 1200 × 630 px. `language` is its ISO 639-1 code, `locale` as Open Graph writes it. */
final readonly class LinkPreviewResource
{
    public const int IMAGE_WIDTH = 1200;
    public const int IMAGE_HEIGHT = 630;

    public function __construct(
        public string $title,
        public string $description,
        public string $url,
        public string $image,
        public string $imageAlt,
        public string $language,
        public string $locale,
    ) {
    }
}
