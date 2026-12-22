<?php

declare(strict_types=1);

namespace App\Dashboard\Resource;

final readonly class RegionFigureResource
{
    public function __construct(
        public string $code,
        public string $name,
        public int $organizations,
    ) {
    }
}
