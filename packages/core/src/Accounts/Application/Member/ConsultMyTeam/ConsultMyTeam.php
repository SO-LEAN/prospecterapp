<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ConsultMyTeam;

final readonly class ConsultMyTeam
{
    public function __construct(
        public string $memberId,
    ) {
    }
}
