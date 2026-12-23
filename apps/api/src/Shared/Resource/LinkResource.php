<?php

declare(strict_types=1);

namespace App\Shared\Resource;

final readonly class LinkResource
{
    public function __construct(
        public string $href,
        public string $method,
    ) {
    }
}
