<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms\ViewMyPlatforms;

final readonly class ViewMyPlatforms
{
    public function __construct(
        public string $memberId,
    ) {
    }
}
