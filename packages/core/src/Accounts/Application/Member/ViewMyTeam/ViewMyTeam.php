<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ViewMyTeam;

final readonly class ViewMyTeam
{
    public function __construct(
        public string $memberId,
    ) {
    }
}
