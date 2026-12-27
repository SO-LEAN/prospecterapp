<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Domain\Port\LoginEmailVerifications;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Authentication, in the scenarios: the addresses a verification code was sent to, by member.
 */
final class InMemoryLoginEmailVerifications implements LoginEmailVerifications
{
    /** @var array<string, list<Email>> by member id */
    private array $codesSent = [];

    public function sendACodeTo(MemberId $member, Email $newEmail): void
    {
        $this->codesSent[$member->value][] = $newEmail;
    }

    /**
     * @return list<Email>
     */
    public function codesSentFor(MemberId $member): array
    {
        return $this->codesSent[$member->value] ?? [];
    }
}
