<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms;

/**
 * One of my prospecting platforms: the address that opens it, and its domain name without `www.`.
 */
final readonly class MyPlatform
{
    public function __construct(
        public string $address,
        public string $host,
    ) {
    }
}
