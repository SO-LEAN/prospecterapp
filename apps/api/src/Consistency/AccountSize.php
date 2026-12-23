<?php

declare(strict_types=1);

namespace App\Consistency;

final readonly class AccountSize
{
    public function __construct(
        public string $accountId,
        public int $organizations,
        public int $followUps,
    ) {
    }
}
