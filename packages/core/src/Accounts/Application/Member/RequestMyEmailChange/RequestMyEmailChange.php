<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\RequestMyEmailChange;

final readonly class RequestMyEmailChange
{
    public function __construct(
        public string $memberId,
        public string $email,
    ) {
    }
}
