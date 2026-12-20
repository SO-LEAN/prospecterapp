<?php

declare(strict_types=1);

namespace App\Consistency;

/**
 * How much an account keeps: the organizations it prospects and their follow-ups, which the lists ordered by their
 * follow-up read whole.
 */
final readonly class AccountSize
{
    public function __construct(
        public string $accountId,
        public int $organizations,
        public int $followUps,
    ) {
    }
}
