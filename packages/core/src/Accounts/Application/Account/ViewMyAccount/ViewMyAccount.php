<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\ViewMyAccount;

final readonly class ViewMyAccount
{
    public function __construct(
        public string $memberId,
    ) {
    }
}
