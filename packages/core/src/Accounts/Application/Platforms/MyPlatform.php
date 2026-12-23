<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms;

final readonly class MyPlatform
{
    public function __construct(
        public string $address,
        public string $host,
    ) {
    }
}
