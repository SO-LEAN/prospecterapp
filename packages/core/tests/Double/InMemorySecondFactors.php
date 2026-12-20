<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Domain\Port\SecondFactors;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Authentication, in the scenarios: the members whose second factor was reset.
 */
final class InMemorySecondFactors implements SecondFactors
{
    /** @var array<string, true> by member id */
    private array $reset = [];

    public function reset(MemberId $member): void
    {
        $this->reset[$member->value] = true;
    }

    public function wasReset(MemberId $member): bool
    {
        return isset($this->reset[$member->value]);
    }
}
