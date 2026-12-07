<?php

declare(strict_types=1);

namespace App\Booking\Resource;

/**
 * What a link preview robot shows of a link: its title and description, the link itself, and its card's picture,
 * 1200 × 630 px, with the text that describes it.
 */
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
    ) {
    }
}
