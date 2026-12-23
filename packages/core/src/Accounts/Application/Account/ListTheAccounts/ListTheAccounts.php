<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\ListTheAccounts;

final readonly class ListTheAccounts
{
    public function __construct(
        public ?string $after,
        public int $max,
    ) {
    }
}
