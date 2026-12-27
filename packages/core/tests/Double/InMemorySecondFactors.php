<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Domain\Port\SecondFactors;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Authentication, in the scenarios: the members who turned a second factor on, and those whose second factor was reset.
 */
final class InMemorySecondFactors implements SecondFactors
{
    /** @var array<string, true> by member id */
    private array $on = [];

    /** @var array<string, true> by member id */
    private array $reset = [];

    public function turnOn(MemberId $member): void
    {
        $this->on[$member->value] = true;
    }

    #[\NoDiscard]
    public function isOn(MemberId $member): bool
    {
        return isset($this->on[$member->value]);
    }

    public function reset(MemberId $member): void
    {
        unset($this->on[$member->value]);
        $this->reset[$member->value] = true;
    }

    public function wasReset(MemberId $member): bool
    {
        return isset($this->reset[$member->value]);
    }
}
