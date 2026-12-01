<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms\ConsultMyPlatforms;

final readonly class ConsultMyPlatforms
{
    public function __construct(
        public string $memberId,
    ) {
    }
}
