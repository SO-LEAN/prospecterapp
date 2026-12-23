<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ListAccounts;

final readonly class ListAccounts
{
    public function __construct(
        public ?string $after,
        public int $max,
    ) {
    }
}
