<?php

declare(strict_types=1);

namespace App\Dashboard\Resource;

/**
 * A French region and how many of my located organizations it holds. The code is the region's INSEE code.
 */
final readonly class RegionFigureResource
{
    public function __construct(
        public string $code,
        public string $name,
        public int $organizations,
    ) {
    }
}
